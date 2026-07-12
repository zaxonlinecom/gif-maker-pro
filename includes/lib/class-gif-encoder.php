<?php
/**
 * Streaming GIF encoder.
 *
 * @package GifMakerPro
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace GMPro\Lib;

if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

final class GifEncoder {

	/** @var resource|null */
	private $handle = null;

	private int $frameIndex = 0;
	private int $loop;
	private bool $finished = false;

	public function __construct(
		string $destination,
		int $loop = 0
	) {
		$handle = fopen(
			$destination,
			'wb'
		);

		if ( false === $handle ) {
			throw new \RuntimeException(
				'Unable to open the GIF output file.'
			);
		}

		$this->handle = $handle;
		$this->loop   = max( 0, $loop );

		$this->writeAll( 'GIF89a' );
	}

	public function addFrame(
		string $frame,
		int $delay
	): void {
		if (
			$this->finished ||
			! is_resource( $this->handle )
		) {
			throw new \RuntimeException(
				'The GIF encoder is not writable.'
			);
		}

		if (
			'GIF87a' !== substr( $frame, 0, 6 ) &&
			'GIF89a' !== substr( $frame, 0, 6 )
		) {
			throw new \RuntimeException(
				'Invalid GIF frame header.'
			);
		}

		if ( strlen( $frame ) < 13 ) {
			throw new \RuntimeException(
				'Incomplete GIF frame data.'
			);
		}

		$packed = ord( $frame[10] );

		$hasGlobalColorTable = (bool) (
			$packed & 0x80
		);

		$colorTableSizeBits =
			$packed & 0x07;

		$globalColorTableLength =
			$hasGlobalColorTable
				? 3 * (
					2 ** (
						$colorTableSizeBits + 1
					)
				)
				: 0;

		$globalColorTable =
			$hasGlobalColorTable
				? substr(
					$frame,
					13,
					$globalColorTableLength
				)
				: '';

		if ( 0 === $this->frameIndex ) {
			$this->writeAll(
				substr(
					$frame,
					6,
					7
				)
			);

			if ( $hasGlobalColorTable ) {
				$this->writeAll(
					$globalColorTable
				);
			}

			$this->writeAll(
				"\x21\xFF\x0BNETSCAPE2.0\x03\x01" .
					$this->word( $this->loop ) .
					"\x00"
			);
		}

		$imageSearchOffset =
			13 + $globalColorTableLength;

		$imagePosition = strpos(
			$frame,
			"\x2C",
			$imageSearchOffset
		);

		if ( false === $imagePosition ) {
			throw new \RuntimeException(
				'Invalid GIF frame image descriptor.'
			);
		}

		$this->writeAll(
			"\x21\xF9\x04\x04" .
				$this->word(
					max( 1, $delay )
				) .
				"\x00\x00"
		);

		$frameData = substr(
			$frame,
			$imagePosition
		);

		if (
			false === $frameData ||
			strlen( $frameData ) < 10
		) {
			throw new \RuntimeException(
				'Invalid GIF frame data.'
			);
		}

		if (
			"\x3B" === substr(
				$frameData,
				-1
			)
		) {
			$frameData = substr(
				$frameData,
				0,
				-1
			);
		}

		if (
			$this->frameIndex > 0 &&
			$hasGlobalColorTable
		) {
			$descriptor = substr(
				$frameData,
				0,
				10
			);

			if ( strlen( $descriptor ) < 10 ) {
				throw new \RuntimeException(
					'Invalid GIF frame descriptor.'
				);
			}

			$descriptorPacked = ord(
				$descriptor[9]
			);

			$descriptor[9] = chr(
				( $descriptorPacked & 0x78 ) |
					0x80 |
					$colorTableSizeBits
			);

			$this->writeAll(
				$descriptor
			);

			$this->writeAll(
				$globalColorTable
			);

			$this->writeAll(
				substr(
					$frameData,
					10
				)
			);
		} else {
			$this->writeAll(
				$frameData
			);
		}

		++$this->frameIndex;
	}

	public function finish(): void {
		if ( $this->finished ) {
			return;
		}

		if ( 0 === $this->frameIndex ) {
			throw new \RuntimeException(
				'No GIF frames were written.'
			);
		}

		$this->writeAll( "\x3B" );
		$this->finished = true;
		$this->close();
	}

	public function abort(): void {
		$this->finished = true;
		$this->close();
	}

	public function __destruct() {
		$this->close();
	}

	private function writeAll(
		string $data
	): void {
		if ( ! is_resource( $this->handle ) ) {
			throw new \RuntimeException(
				'The GIF output stream is closed.'
			);
		}

		$length = strlen( $data );
		$offset = 0;

		while ( $offset < $length ) {
			$written = fwrite(
				$this->handle,
				substr(
					$data,
					$offset
				)
			);

			if (
				false === $written ||
				0 === $written
			) {
				throw new \RuntimeException(
					'Unable to write GIF data.'
				);
			}

			$offset += $written;
		}
	}

	private function close(): void {
		if ( is_resource( $this->handle ) ) {
			fclose( $this->handle );
		}

		$this->handle = null;
	}

	private function word( int $int ): string {
		return chr( $int & 0xff ) .
			chr( ( $int >> 8 ) & 0xff );
	}
}
