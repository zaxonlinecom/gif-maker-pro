<?php
/**
 * GIF generation using Imagick or GD.
 *
 * @package GifMakerPro
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace GMPro;

use GMPro\Lib\GifEncoder;

if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

final class GifGenerator {

	private const BASE_MEMORY_BYTES =
		96 * MB_IN_BYTES;

	private const SOURCE_BYTES_PER_PIXEL = 8;
	private const CANVAS_BYTES_PER_PIXEL = 16;

	public static function generate(
		array $imagePaths,
		array $intervals,
		string $destination,
		array $settings = array()
	): array {
		if (
			count( $imagePaths ) < 2 ||
			count( $imagePaths ) !== count( $intervals )
		) {
			return array(
				'success'   => false,
				'error_key' => 'generation_invalid_input_error',
			);
		}

		if ( function_exists( 'wp_raise_memory_limit' ) ) {
			wp_raise_memory_limit( 'image' );
		}

		$inspection = self::inspectImages(
			$imagePaths
		);

		if ( null === $inspection ) {
			return array(
				'success'   => false,
				'error_key' => 'generation_invalid_input_error',
			);
		}

		if (
			! self::hasEnoughMemory(
				self::estimateAdditionalMemory(
					$inspection
				)
			)
		) {
			return array(
				'success'   => false,
				'error_key' => 'generation_resource_error',
			);
		}

		if (
			extension_loaded( 'imagick' ) &&
			class_exists( '\\Imagick' )
		) {
			$imagickResult =
				self::generateWithImagick(
					$imagePaths,
					$intervals,
					$destination,
					$inspection
				);

			if ( ! empty( $imagickResult['success'] ) ) {
				return $imagickResult;
			}
		}

		if ( ! extension_loaded( 'gd' ) ) {
			return array(
				'success'   => false,
				'error_key' => 'generation_requirements_error',
			);
		}

		return self::generateWithGd(
			$imagePaths,
			$intervals,
			$destination,
			$inspection
		);
	}

	public static function configuredMemoryRequirement(
		array $settings
	): int {
		$maxWidth = max(
			1,
			(int) (
				$settings['max_image_width'] ?? 1
			)
		);

		$maxHeight = max(
			1,
			(int) (
				$settings['max_image_height'] ?? 1
			)
		);

		$maxTotalPixels = max(
			1,
			(int) (
				$settings['max_total_pixels'] ?? 1
			)
		);

		$largestAllowedPixels = min(
			$maxTotalPixels,
			$maxWidth * $maxHeight
		);

		$maxFileSize = max(
			1,
			(int) (
				$settings['max_file_size_mb'] ?? 1
			)
		) * MB_IN_BYTES;

		$animationBytes =
			extension_loaded( 'imagick' ) &&
			class_exists( '\\Imagick' )
				? $largestAllowedPixels *
					max(
						2,
						(int) (
							$settings['max_images'] ?? 2
						)
					) *
					4
				: 0;

		return self::BASE_MEMORY_BYTES +
			( $largestAllowedPixels *
				self::SOURCE_BYTES_PER_PIXEL ) +
			( $largestAllowedPixels *
				self::CANVAS_BYTES_PER_PIXEL ) +
			$animationBytes +
			( $maxFileSize * 2 );
	}

	private static function generateWithImagick(
		array $imagePaths,
		array $intervals,
		string $destination,
		array $inspection
	): array {
		$animation = null;

		try {
			$animation = new \Imagick();
			$animation->setFormat( 'gif' );

			$maxWidth =
				(int) $inspection['max_width'];

			$maxHeight =
				(int) $inspection['max_height'];

			foreach ( $imagePaths as $index => $path ) {
				$frame  = new \Imagick( $path );
				$canvas = new \Imagick();

				try {
					$canvas->newImage(
						$maxWidth,
						$maxHeight,
						new \ImagickPixel( 'white' )
					);

					$canvas->setImageFormat( 'gif' );

					$x = (int) floor(
						( $maxWidth -
							$frame->getImageWidth() ) /
							2
					);

					$y = (int) floor(
						( $maxHeight -
							$frame->getImageHeight() ) /
							2
					);

					$canvas->compositeImage(
						$frame,
						\Imagick::COMPOSITE_OVER,
						$x,
						$y
					);

					$canvas->stripImage();

					$canvas->quantizeImage(
						256,
						\Imagick::COLORSPACE_RGB,
						0,
						false,
						false
					);

					$canvas->setImageDelay(
						max(
							1,
							(int) round(
								( (int) $intervals[ $index ] ) /
									10
							)
						)
					);

					$canvas->setImageDispose(
						\Imagick::DISPOSE_NONE
					);

					$canvas->setImagePage(
						$maxWidth,
						$maxHeight,
						0,
						0
					);

					$animation->addImage(
						$canvas
					);
				} finally {
					$frame->clear();
					$frame->destroy();
					$canvas->clear();
					$canvas->destroy();
				}
			}

			$result = $animation->writeImages(
				$destination,
				true
			);

			if ( ! $result ) {
				return array(
					'success'   => false,
					'error_key' => 'generation_write_error',
				);
			}

			return array(
				'success' => true,
			);
		} catch ( \Throwable $throwable ) {
			return array(
				'success'   => false,
				'error_key' => self::isLikelyResourceError(
					$throwable
				)
					? 'generation_resource_error'
					: 'generation_error',
			);
		} finally {
			if ( $animation instanceof \Imagick ) {
				$animation->clear();
				$animation->destroy();
			}
		}
	}

	private static function generateWithGd(
		array $imagePaths,
		array $intervals,
		string $destination,
		array $inspection
	): array {
		$encoder = null;
		$image   = null;
		$canvas  = null;

		try {
			$encoder = new GifEncoder(
				$destination,
				0
			);

			$maxWidth =
				(int) $inspection['max_width'];

			$maxHeight =
				(int) $inspection['max_height'];

			foreach ( $imagePaths as $index => $path ) {
				$image = self::createPreparedImage(
					$path
				);

				if ( ! $image instanceof \GdImage ) {
					throw new \RuntimeException(
						'Unable to decode an input image.'
					);
				}

				$canvas = imagecreatetruecolor(
					$maxWidth,
					$maxHeight
				);

				if ( ! $canvas instanceof \GdImage ) {
					throw new \RuntimeException(
						'Unable to allocate the GIF canvas.'
					);
				}

				$background = imagecolorallocate(
					$canvas,
					255,
					255,
					255
				);

				imagefilledrectangle(
					$canvas,
					0,
					0,
					$maxWidth,
					$maxHeight,
					$background
				);

				$srcW = imagesx( $image );
				$srcH = imagesy( $image );

				$dstX = (int) floor(
					( $maxWidth - $srcW ) / 2
				);

				$dstY = (int) floor(
					( $maxHeight - $srcH ) / 2
				);

				imagecopy(
					$canvas,
					$image,
					$dstX,
					$dstY,
					0,
					0,
					$srcW,
					$srcH
				);

				imagedestroy( $image );
				$image = null;

				imagetruecolortopalette(
					$canvas,
					false,
					255
				);

				ob_start();

				try {
					$written  = imagegif( $canvas );
					$gifFrame = (string) ob_get_contents();
				} finally {
					ob_end_clean();
				}

				imagedestroy( $canvas );
				$canvas = null;

				if (
					! $written ||
					'' === $gifFrame
				) {
					throw new \RuntimeException(
						'Unable to encode a GIF frame.'
					);
				}

				$encoder->addFrame(
					$gifFrame,
					max(
						1,
						(int) round(
							( (int) $intervals[ $index ] ) /
								10
						)
					)
				);

				unset( $gifFrame );
			}

			$encoder->finish();

			return array(
				'success' => true,
			);
		} catch ( \Throwable $throwable ) {
			if ( $encoder instanceof GifEncoder ) {
				$encoder->abort();
			}

			return array(
				'success'   => false,
				'error_key' => self::isLikelyResourceError(
					$throwable
				)
					? 'generation_resource_error'
					: 'generation_error',
			);
		} finally {
			if ( $image instanceof \GdImage ) {
				imagedestroy( $image );
			}

			if ( $canvas instanceof \GdImage ) {
				imagedestroy( $canvas );
			}
		}
	}

	private static function inspectImages(
		array $imagePaths
	): ?array {
		$maxWidth        = 0;
		$maxHeight       = 0;
		$maxSourcePixels = 0;
		$maxFileSize     = 0;

		foreach ( $imagePaths as $path ) {
			if (
				! is_string( $path ) ||
				! is_file( $path ) ||
				! is_readable( $path )
			) {
				return null;
			}

			$size = @getimagesize( $path );

			if (
				! is_array( $size ) ||
				empty( $size[0] ) ||
				empty( $size[1] )
			) {
				return null;
			}

			$width  = (int) $size[0];
			$height = (int) $size[1];

			$maxWidth = max(
				$maxWidth,
				$width
			);

			$maxHeight = max(
				$maxHeight,
				$height
			);

			$maxSourcePixels = max(
				$maxSourcePixels,
				$width * $height
			);

			$fileSize = filesize( $path );

			if ( false !== $fileSize ) {
				$maxFileSize = max(
					$maxFileSize,
					(int) $fileSize
				);
			}
		}

		if (
			$maxWidth < 1 ||
			$maxHeight < 1
		) {
			return null;
		}

		return array(
			'max_width'         => $maxWidth,
			'max_height'        => $maxHeight,
			'max_source_pixels' =>
				$maxSourcePixels,
			'max_file_size'     => $maxFileSize,
			'frame_count'       =>
				count( $imagePaths ),
		);
	}

	private static function estimateAdditionalMemory(
		array $inspection
	): int {
		$canvasPixels =
			(int) $inspection['max_width'] *
			(int) $inspection['max_height'];

		$animationBytes =
			extension_loaded( 'imagick' ) &&
			class_exists( '\\Imagick' )
				? $canvasPixels *
					max(
						2,
						(int) $inspection['frame_count']
					) *
					4
				: 0;

		return 32 * MB_IN_BYTES +
			( (int) $inspection['max_source_pixels'] * self::SOURCE_BYTES_PER_PIXEL ) +
			( $canvasPixels *
				self::CANVAS_BYTES_PER_PIXEL ) +
			$animationBytes +
			( (int) $inspection['max_file_size'] * 2 );
	}

	private static function hasEnoughMemory(
		int $additionalBytes
	): bool {
		$memoryLimit = self::iniBytes(
			(string) ini_get( 'memory_limit' )
		);

		if ( -1 === $memoryLimit ) {
			return true;
		}

		if ( $memoryLimit <= 0 ) {
			return false;
		}

		$safeLimit = (int) floor(
			$memoryLimit * 0.9
		);

		return memory_get_usage( true ) +
			max( 0, $additionalBytes ) <=
			$safeLimit;
	}

	private static function iniBytes(
		string $value
	): int {
		$value = trim( $value );

		if ( '-1' === $value ) {
			return -1;
		}

		if ( '' === $value ) {
			return 0;
		}

		$unit = strtolower(
			substr( $value, -1 )
		);

		$number = (float) $value;

		return match ( $unit ) {
			'g' => (int) round(
				$number * 1024 * 1024 * 1024
			),
			'm' => (int) round(
				$number * 1024 * 1024
			),
			'k' => (int) round(
				$number * 1024
			),
			default => (int) round( $number ),
		};
	}

	private static function createPreparedImage(
		string $path
	): ?\GdImage {
		$mime = Plugin::detect_image_mime(
			$path
		);

		$image = match ( $mime ) {
			'image/jpeg' =>
				function_exists(
					'imagecreatefromjpeg'
				)
					? @imagecreatefromjpeg( $path )
					: false,
			'image/png' =>
				function_exists(
					'imagecreatefrompng'
				)
					? @imagecreatefrompng( $path )
					: false,
			'image/webp' =>
				function_exists(
					'imagecreatefromwebp'
				)
					? @imagecreatefromwebp( $path )
					: false,
			default => false,
		};

		return $image instanceof \GdImage
			? $image
			: null;
	}

	private static function isLikelyResourceError(
		\Throwable $throwable
	): bool {
		$message = strtolower(
			$throwable->getMessage()
		);

		return str_contains( $message, 'memory' ) ||
			str_contains( $message, 'allocate' ) ||
			str_contains( $message, 'resource' ) ||
			str_contains( $message, 'cache' ) ||
			str_contains( $message, 'insufficient' ) ||
			str_contains( $message, 'canvas' );
	}
}
