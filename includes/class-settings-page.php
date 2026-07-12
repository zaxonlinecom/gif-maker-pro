<?php
declare(strict_types=1);

namespace GMPro;

if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

final class SettingsPage {

	public static function render(): void {
		if (
			! current_user_can(
				'manage_options'
			)
		) {
			wp_die(
				esc_html(
					I18n::t(
						'admin_only'
					)
				)
			);
		}

		$settings =
			Plugin::get_settings();

		if (
			isset(
				$_POST['gmpro_save_settings']
			) &&
			check_admin_referer(
				'gmpro_save_settings_action',
				'gmpro_save_settings_nonce'
			)
		) {
			$saveResult =
				self::save(
					$settings
				);

			$settings =
				$saveResult['settings'];

			if (
				'' !== $saveResult['error']
			) {
				echo '<div class="notice notice-error"><p>' .
					esc_html(
						$saveResult['error']
					) .
					'</p></div>';
			} else {
				echo '<div class="notice notice-success"><p>' .
					esc_html(
						I18n::t(
							'saved'
						)
					) .
					'</p></div>';
			}
		}
		?>
		<div
			class="wrap"
			dir="
			<?php
			echo esc_attr(
				I18n::dir()
			);
			?>
			"
		>
			<h1>
				<?php
				echo esc_html(
					I18n::t(
						'settings'
					)
				);
				?>
			</h1>

			<p>
				<strong>
					<?php
					echo esc_html(
						I18n::t(
							'copy_shortcode'
						)
					);
					?>
				</strong>

				<code>[gif_maker_pro]</code>
			</p>

			<form method="post">
				<?php
				wp_nonce_field(
					'gmpro_save_settings_action',
					'gmpro_save_settings_nonce'
				);
				?>

				<table
					class="form-table"
					role="presentation"
				>
					<tbody>
						<tr>
							<th scope="row">
								<label for="gmpro_access_mode">
									<?php
									echo esc_html(
										I18n::t(
											'access_mode'
										)
									);
									?>
								</label>
							</th>

							<td>
								<select
									id="gmpro_access_mode"
									name="gmpro_settings[access_mode]"
								>
									<option
										value="both"
										<?php
										selected(
											$settings['access_mode'],
											'both'
										);
										?>
									>
										<?php
										echo esc_html(
											I18n::t(
												'access_mode_both'
											)
										);
										?>
									</option>

									<option
										value="logged_in"
										<?php
										selected(
											$settings['access_mode'],
											'logged_in'
										);
										?>
									>
										<?php
										echo esc_html(
											I18n::t(
												'access_mode_logged_in'
											)
										);
										?>
									</option>

									<option
										value="visitors"
										<?php
										selected(
											$settings['access_mode'],
											'visitors'
										);
										?>
									>
										<?php
										echo esc_html(
											I18n::t(
												'access_mode_visitors'
											)
										);
										?>
									</option>
								</select>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="gmpro_upload_mode">
									<?php
									echo esc_html(
										I18n::t(
											'upload_mode'
										)
									);
									?>
								</label>
							</th>

							<td>
								<select
									id="gmpro_upload_mode"
									name="gmpro_settings[upload_mode]"
								>
									<option
										value="generate"
										<?php
										selected(
											$settings['upload_mode'],
											'generate'
										);
										?>
									>
										<?php
										echo esc_html(
											I18n::t(
												'upload_mode_generate'
											)
										);
										?>
									</option>

									<option
										value="immediate"
										<?php
										selected(
											$settings['upload_mode'],
											'immediate'
										);
										?>
									>
										<?php
										echo esc_html(
											I18n::t(
												'upload_mode_immediate'
											)
										);
										?>
									</option>
								</select>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="gmpro_max_images">
									<?php
									echo esc_html(
										I18n::t(
											'max_images'
										)
									);
									?>
								</label>
							</th>

							<td>
								<input
									id="gmpro_max_images"
									type="number"
									min="2"
									max="30"
									name="gmpro_settings[max_images]"
									value="
									<?php
									echo esc_attr(
										(string) $settings['max_images']
									);
									?>
									"
									class="small-text"
								>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<?php
								echo esc_html(
									I18n::t(
										'allowed_formats'
									)
								);
								?>
							</th>

							<td>
								<?php
								foreach (
									Plugin::allowed_format_map() as
									$ext => $mime
								) :
									?>
									<label style="margin-inline-end:12px;">
										<input
											type="checkbox"
											name="gmpro_settings[allowed_formats][]"
											value="
											<?php
											echo esc_attr(
												$ext
											);
											?>
											"
											<?php
											checked(
												in_array(
													$ext,
													$settings['allowed_formats'],
													true
												)
											);
											?>
										>

										<?php
										echo esc_html(
											strtoupper(
												$ext
											)
										);
										?>
									</label>
								<?php endforeach; ?>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="gmpro_max_file_size_mb">
									<?php
									echo esc_html(
										I18n::t(
											'max_file_size_mb'
										)
									);
									?>
								</label>
							</th>

							<td>
								<input
									id="gmpro_max_file_size_mb"
									type="number"
									min="1"
									max="20"
									name="gmpro_settings[max_file_size_mb]"
									value="
									<?php
									echo esc_attr(
										(string) $settings['max_file_size_mb']
									);
									?>
									"
									class="small-text"
								>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<?php
								echo esc_html(
									I18n::t(
										'server_side_limits'
									)
								);
								?>
							</th>

														<td>
								<label
									for="gmpro_max_image_width"
									style="display:inline-block;margin-inline-end:16px;vertical-align:top;"
								>
									<span style="display:block;margin-bottom:6px;line-height:1.35;">
										<?php
										echo esc_html(
											I18n::t(
												'max_image_width'
											)
										);
										?>
									</span>

									<input
										id="gmpro_max_image_width"
										type="number"
										min="100"
										max="10000"
										name="gmpro_settings[max_image_width]"
										<?php
										echo 'value="' . esc_attr(
											(string) $settings['max_image_width']
										) . '"';
										?>
										class="small-text"
									>
								</label>

								<label
									for="gmpro_max_image_height"
									style="display:inline-block;margin-inline-end:16px;vertical-align:top;"
								>
									<span style="display:block;margin-bottom:6px;line-height:1.35;">
										<?php
										echo esc_html(
											I18n::t(
												'max_image_height'
											)
										);
										?>
									</span>

									<input
										id="gmpro_max_image_height"
										type="number"
										min="100"
										max="10000"
										name="gmpro_settings[max_image_height]"
										<?php
										echo 'value="' . esc_attr(
											(string) $settings['max_image_height']
										) . '"';
										?>
										class="small-text"
									>
								</label>

								<label
									for="gmpro_max_total_megapixels"
									style="display:inline-block;margin-inline-end:16px;vertical-align:top;"
								>
									<span style="display:block;margin-bottom:6px;line-height:1.35;">
										<?php
										echo esc_html(
											I18n::t(
												'max_total_pixels'
											)
										);
										?>
									</span>

									<input
										id="gmpro_max_total_megapixels"
										type="number"
										min="1"
										max="50"
										step="1"
										name="gmpro_settings[max_total_megapixels]"
										<?php
										echo 'value="' . esc_attr(
											(string) (
												(int) $settings['max_total_pixels'] /
												1000000
											)
										) . '"';
										?>
										class="small-text"
									>
								</label>

								<label
									for="gmpro_max_interval_seconds"
									style="display:inline-block;vertical-align:top;"
								>
									<span style="display:block;margin-bottom:6px;line-height:1.35;">
										<?php
										echo esc_html(
											I18n::t(
												'max_interval_ms'
											)
										);
										?>
									</span>

									<input
										id="gmpro_max_interval_seconds"
										type="number"
										min="0.1"
										max="60"
										step="0.1"
										name="gmpro_settings[max_interval_seconds]"
										<?php
										echo 'value="' . esc_attr(
											(string) (
												(int) $settings['max_interval_ms'] /
												1000
											)
										) . '"';
										?>
										class="small-text"
									>
								</label>

								<p class="description">
									<?php
									echo esc_html(
										I18n::t(
											'server_side_limits_help'
										)
									);
									?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="gmpro_randomize_temp_filenames">
									<?php
									echo esc_html(
										I18n::t(
											'temp_filename_mode'
										)
									);
									?>
								</label>
							</th>

							<td>
								<select
									id="gmpro_randomize_temp_filenames"
									name="gmpro_settings[randomize_temp_filenames]"
								>
									<option
										value="1"
										<?php
										selected(
											(int) $settings['randomize_temp_filenames'],
											1
										);
										?>
									>
										<?php
										echo esc_html(
											I18n::t(
												'temp_filename_randomized'
											)
										);
										?>
									</option>

									<option
										value="0"
										<?php
										selected(
											(int) $settings['randomize_temp_filenames'],
											0
										);
										?>
									>
										<?php
										echo esc_html(
											I18n::t(
												'temp_filename_original'
											)
										);
										?>
									</option>
								</select>

								<p class="description">
									<?php
									echo esc_html(
										I18n::t(
											'temp_filename_mode_help'
										)
									);
									?>
								</p>
							</td>
						</tr>

						<tr class="gmpro-daily-limit-setting gmpro-daily-limit-logged-in">
							<th scope="row">
								<label for="gmpro_logged_in_daily_limit">
									<?php
									echo esc_html(
										I18n::t(
											'logged_in_daily_limit'
										)
									);
									?>
								</label>
							</th>

							<td>
								<input
									id="gmpro_logged_in_daily_limit"
									type="number"
									min="1"
									max="10000"
									name="gmpro_settings[logged_in_daily_limit]"
									value="
									<?php
									echo esc_attr(
										(string) $settings['logged_in_daily_limit']
									);
									?>
									"
									class="small-text"
								>

								<p class="description">
									<?php
									echo esc_html(
										I18n::t(
											'logged_in_daily_limit_help'
										)
									);
									?>
								</p>
							</td>
						</tr>

						<tr class="gmpro-daily-limit-setting gmpro-daily-limit-visitors">
							<th scope="row">
								<label for="gmpro_visitor_daily_limit">
									<?php
									echo esc_html(
										I18n::t(
											'visitor_daily_limit'
										)
									);
									?>
								</label>
							</th>

							<td>
								<input
									id="gmpro_visitor_daily_limit"
									type="number"
									min="1"
									max="10000"
									name="gmpro_settings[visitor_daily_limit]"
									value="
									<?php
									echo esc_attr(
										(string) $settings['visitor_daily_limit']
									);
									?>
									"
									class="small-text"
								>

								<p class="description">
									<?php
									echo esc_html(
										I18n::t(
											'visitor_daily_limit_help'
										)
									);
									?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="gmpro_recaptcha_site_key">
									<?php
									echo esc_html(
										I18n::t(
											'recaptcha_site_key'
										)
									);
									?>
								</label>
							</th>

							<td>
								<input
									id="gmpro_recaptcha_site_key"
									type="text"
									name="gmpro_settings[recaptcha_site_key]"
									value="
									<?php
									echo esc_attr(
										(string) $settings['recaptcha_site_key']
									);
									?>
									"
									class="regular-text"
									autocomplete="off"
								>

								<p class="description">
									<?php
									echo esc_html(
										I18n::t(
											'recaptcha_pair_help'
										)
									);
									?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="gmpro_recaptcha_secret_key">
									<?php
									echo esc_html(
										I18n::t(
											'recaptcha_secret_key'
										)
									);
									?>
								</label>
							</th>

							<td>
								<input
									id="gmpro_recaptcha_secret_key"
									type="password"
									name="gmpro_settings[recaptcha_secret_key]"
									value=""
									class="regular-text"
									autocomplete="new-password"
									placeholder="
									<?php
									echo esc_attr(
										! empty(
											$settings['recaptcha_secret_key']
										)
											? I18n::t(
												'recaptcha_secret_saved'
											)
											: ''
									);
									?>
									"
								>

								<p class="description">
									<?php
									echo esc_html(
										I18n::t(
											'recaptcha_secret_help'
										)
									);
									?>
								</p>

								<?php
								if (
									! empty(
										$settings['recaptcha_secret_key']
									)
								) :
									?>
									<label>
										<input
											type="checkbox"
											name="gmpro_settings[remove_recaptcha_secret]"
											value="1"
										>

										<?php
										echo esc_html(
											I18n::t(
												'remove_recaptcha_secret'
											)
										);
										?>
									</label>
								<?php endif; ?>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<?php
								echo esc_html(
									I18n::t(
										'store_gifs'
									)
								);
								?>
							</th>

							<td>
								<label>
									<input
										type="checkbox"
										name="gmpro_settings[store_gifs]"
										value="1"
										<?php
										checked(
											(bool) $settings['store_gifs']
										);
										?>
									>

									<?php
									echo esc_html(
										I18n::t(
											'store_gifs'
										)
									);
									?>
								</label>

								<p class="description">
									<?php
									echo esc_html(
										I18n::t(
											'store_gifs_help'
										)
									);
									?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="gmpro_frames_per_row">
									<?php
									echo esc_html(
										I18n::t(
											'frames_per_row'
										)
									);
									?>
								</label>
							</th>

							<td>
								<select
									id="gmpro_frames_per_row"
									name="gmpro_settings[frames_per_row]"
								>
									<option
										value="1"
										<?php
										selected(
											(int) (
												$settings['frames_per_row'] ?? 3
											),
											1
										);
										?>
									>
										1
									</option>

									<option
										value="2"
										<?php
										selected(
											(int) (
												$settings['frames_per_row'] ?? 3
											),
											2
										);
										?>
									>
										2
									</option>

									<option
										value="3"
										<?php
										selected(
											(int) (
												$settings['frames_per_row'] ?? 3
											),
											3
										);
										?>
									>
										3
									</option>
								</select>

								<p class="description">
									<?php
									echo esc_html(
										I18n::t(
											'frames_per_row_help'
										)
									);
									?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="gmpro_frame_layout">
									<?php
									echo esc_html(
										I18n::t(
											'frame_layout'
										)
									);
									?>
								</label>
							</th>

							<td>
								<select
									id="gmpro_frame_layout"
									name="gmpro_settings[frame_layout]"
								>
									<option
										value="grid"
										<?php
										selected(
											$settings['frame_layout'] ?? 'grid',
											'grid'
										);
										?>
									>
										<?php
										echo esc_html(
											I18n::t(
												'frame_layout_grid'
											)
										);
										?>
									</option>

									<option
										value="slider"
										<?php
										selected(
											$settings['frame_layout'] ?? 'grid',
											'slider'
										);
										?>
									>
										<?php
										echo esc_html(
											I18n::t(
												'frame_layout_slider'
											)
										);
										?>
									</option>
								</select>

								<p class="description">
									<?php
									echo esc_html(
										I18n::t(
											'frame_layout_help'
										)
									);
									?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="gmpro_plugin_theme_variant">
									<?php
									echo esc_html(
										I18n::t(
											'plugin_theme_variant'
										)
									);
									?>
								</label>
							</th>

							<td>
								<select
									id="gmpro_plugin_theme_variant"
									name="gmpro_settings[plugin_theme_variant]"
								>
									<option
										value="light"
										<?php
										selected(
											$settings['plugin_theme_variant'],
											'light'
										);
										?>
									>
										<?php
										echo esc_html(
											I18n::t(
												'plugin_theme_light'
											)
										);
										?>
									</option>

									<option
										value="dark"
										<?php
										selected(
											$settings['plugin_theme_variant'],
											'dark'
										);
										?>
									>
										<?php
										echo esc_html(
											I18n::t(
												'plugin_theme_dark'
											)
										);
										?>
									</option>
								</select>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<?php
								echo esc_html(
									I18n::t(
										'light_mode_colors'
									)
								);
								?>
							</th>

							<td>
								<fieldset>
									<label
										for="gmpro_light_background_color"
										style="display:inline-block;margin-inline-end:16px;"
									>
										<?php
										echo esc_html(
											I18n::t(
												'background_color'
											)
										);
										?>
										<br>

										<input
											id="gmpro_light_background_color"
											type="color"
											name="gmpro_settings[light_background_color]"
											value="
											<?php
											echo esc_attr(
												(string) $settings['light_background_color']
											);
											?>
											"
										>
									</label>

									<label
										for="gmpro_light_text_color"
										style="display:inline-block;margin-inline-end:16px;"
									>
										<?php
										echo esc_html(
											I18n::t(
												'text_color'
											)
										);
										?>
										<br>

										<input
											id="gmpro_light_text_color"
											type="color"
											name="gmpro_settings[light_text_color]"
											value="
											<?php
											echo esc_attr(
												(string) $settings['light_text_color']
											);
											?>
											"
										>
									</label>

									<label
										for="gmpro_light_button_color"
										style="display:inline-block;"
									>
										<?php
										echo esc_html(
											I18n::t(
												'button_color'
											)
										);
										?>
										<br>

										<input
											id="gmpro_light_button_color"
											type="color"
											name="gmpro_settings[light_button_color]"
											value="
											<?php
											echo esc_attr(
												(string) $settings['light_button_color']
											);
											?>
											"
										>
									</label>
								</fieldset>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<?php
								echo esc_html(
									I18n::t(
										'dark_mode_colors'
									)
								);
								?>
							</th>

							<td>
								<fieldset>
									<label
										for="gmpro_dark_background_color"
										style="display:inline-block;margin-inline-end:16px;"
									>
										<?php
										echo esc_html(
											I18n::t(
												'background_color'
											)
										);
										?>
										<br>

										<input
											id="gmpro_dark_background_color"
											type="color"
											name="gmpro_settings[dark_background_color]"
											value="
											<?php
											echo esc_attr(
												(string) $settings['dark_background_color']
											);
											?>
											"
										>
									</label>

									<label
										for="gmpro_dark_text_color"
										style="display:inline-block;margin-inline-end:16px;"
									>
										<?php
										echo esc_html(
											I18n::t(
												'text_color'
											)
										);
										?>
										<br>

										<input
											id="gmpro_dark_text_color"
											type="color"
											name="gmpro_settings[dark_text_color]"
											value="
											<?php
											echo esc_attr(
												(string) $settings['dark_text_color']
											);
											?>
											"
										>
									</label>

									<label
										for="gmpro_dark_button_color"
										style="display:inline-block;"
									>
										<?php
										echo esc_html(
											I18n::t(
												'button_color'
											)
										);
										?>
										<br>

										<input
											id="gmpro_dark_button_color"
											type="color"
											name="gmpro_settings[dark_button_color]"
											value="
											<?php
											echo esc_attr(
												(string) $settings['dark_button_color']
											);
											?>
											"
										>
									</label>
								</fieldset>
							</td>
						</tr>
					</tbody>
				</table>

				<p>
					<button
						type="submit"
						name="gmpro_save_settings"
						class="button button-primary"
					>
						<?php
						echo esc_html(
							I18n::t(
								'save_settings'
							)
						);
						?>
					</button>
				</p>
			</form>
		</div>

		<?php
	}

	public static function render_stats(): void {
		if (
			! current_user_can(
				'manage_options'
			)
		) {
			wp_die(
				esc_html(
					I18n::t(
						'admin_only'
					)
				)
			);
		}

		$currentPage = isset(
			$_GET['paged']
		)
			? max(
				1,
				(int) wp_unslash(
					$_GET['paged']
				)
			)
			: 1;

		$perPage = 10;

		$media =
			Plugin::get_media_items(
				$currentPage,
				$perPage
			);

		$totalCreated =
			Plugin::get_total_created_gifs();

		$totalMedia =
			Plugin::get_total_gifs();

		$totalPages = max(
			1,
			(int) ceil(
				$totalMedia /
				$perPage
			)
		);

		$requirements =
			Plugin::get_requirements_report();
		?>
		<div
			class="wrap"
			dir="
			<?php
			echo esc_attr(
				I18n::dir()
			);
			?>
			"
		>
			<h1>
				<?php
				echo esc_html(
					I18n::t(
						'stats'
					)
				);
				?>
			</h1>

			<p>
				<strong>
					<?php
					echo esc_html(
						I18n::t(
							'total_created_gifs'
						)
					);
					?>
					:
				</strong>

				<?php
				echo esc_html(
					(string) $totalCreated
				);
				?>
			</p>

			<h2>
				<?php
				echo esc_html(
					I18n::t(
						'requirements'
					)
				);
				?>
			</h2>

			<table class="widefat striped">
				<thead>
					<tr>
						<th>
							<?php
							echo esc_html(
								I18n::t(
									'requirement'
								)
							);
							?>
						</th>

						<th>
							<?php
							echo esc_html(
								I18n::t(
									'required'
								)
							);
							?>
						</th>

						<th>
							<?php
							echo esc_html(
								I18n::t(
									'current'
								)
							);
							?>
						</th>

						<th>
							<?php
							echo esc_html(
								I18n::t(
									'result'
								)
							);
							?>
						</th>
					</tr>
				</thead>

				<tbody>
					<?php
					foreach (
						$requirements as $row
					) :
						?>
						<tr>
							<td>
								<?php
								echo esc_html(
									(string) $row['label']
								);
								?>
							</td>

							<td>
								<?php
								echo esc_html(
									(string) $row['required']
								);
								?>
							</td>

							<td>
								<?php
								echo esc_html(
									(string) $row['current']
								);
								?>
							</td>

							<td>
								<span
									style="font-weight:600;color:
									<?php
									echo esc_attr(
										$row['ok']
											? '#1a7f37'
											: '#b42318'
									);
									?>
									;"
								>
									<?php
									echo esc_html(
										$row['ok']
											? I18n::t(
												'ok'
											)
																: I18n::t(
																	'not_ok'
																)
									);
									?>
								</span>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<h2 style="margin-top:24px;">
				<?php
				echo esc_html(
					I18n::t(
						'list_gifs'
					)
				);
				?>
			</h2>

			<?php if ( array() === $media ) : ?>
				<p>
					<?php
					echo esc_html(
						I18n::t(
							'no_media'
						)
					);
					?>
				</p>
			<?php else : ?>
				<div
					class="gmpro-bulk-actions"
					style="margin:12px 0;"
				>
					<label style="margin-inline-end:12px;">
						<input
							type="checkbox"
							id="gmpro-select-all-gifs"
						>

						<?php
						echo esc_html(
							I18n::t(
								'select_all'
							)
						);
						?>
					</label>

					<button
						type="button"
						class="button button-secondary"
						id="gmpro-delete-selected-gifs"
					>
						<?php
						echo esc_html(
							I18n::t(
								'delete_selected'
							)
						);
						?>
					</button>
				</div>

				<table class="widefat striped">
					<thead>
						<tr>
							<th style="width:40px;">
								<input
									type="checkbox"
									id="gmpro-select-all-gifs-head"
								>
							</th>

							<th>
								<?php
								echo esc_html(
									I18n::t(
										'name'
									)
								);
								?>
							</th>

							<th>
								<?php
								echo esc_html(
									I18n::t(
										'status'
									)
								);
								?>
							</th>

							<th>
								<?php
								echo esc_html(
									I18n::t(
										'size'
									)
								);
								?>
							</th>

							<th>
								<?php
								echo esc_html(
									I18n::t(
										'created_at'
									)
								);
								?>
							</th>

							<th>
								<?php
								echo esc_html(
									I18n::t(
										'expires_at'
									)
								);
								?>
							</th>

							<th>
								<?php
								echo esc_html(
									I18n::t(
										'actions'
									)
								);
								?>
							</th>
						</tr>
					</thead>

					<tbody>
						<?php
						foreach (
							$media as $item
						) :
							?>
							<tr>
								<td>
									<input
										type="checkbox"
										class="gmpro-media-checkbox"
										value="
										<?php
										echo esc_attr(
											(string) $item->id
										);
										?>
										"
									>
								</td>

								<td>
									<a
										href="
										<?php
										echo esc_url(
											(string) $item->url
										);
										?>
										"
										target="_blank"
										rel="noopener noreferrer"
									>
										<?php
										echo esc_html(
											(string) $item->original_name
										);
										?>
									</a>
								</td>

								<td>
									<?php
									echo esc_html(
										(int) $item->is_stored === 1
											? I18n::t(
												'stored'
											)
											: I18n::t(
												'temporary'
											)
									);
									?>
								</td>

								<td>
									<?php
									echo esc_html(
										size_format(
											(int) $item->file_size
										)
									);
									?>
								</td>

								<td>
									<?php
									echo esc_html(
										(string) $item->created_at
									);
									?>
								</td>

								<td>
									<?php
									echo esc_html(
										(int) $item->is_stored === 1 ||
										empty(
											$item->expires_at
										)
											? I18n::t(
												'never'
											)
											: (string) $item->expires_at
									);
									?>
								</td>

								<td>
									<button
										type="button"
										class="button button-secondary gmpro-delete-media"
										data-id="
										<?php
										echo esc_attr(
											(string) $item->id
										);
										?>
										"
									>
										<?php
										echo esc_html(
											I18n::t(
												'delete'
											)
										);
										?>
									</button>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<?php
				if (
					$totalPages > 1
				) :
					?>
					<div
						class="tablenav"
						style="margin-top:12px;"
					>
						<div class="tablenav-pages">
							<span class="displaying-num">
								<?php
								echo esc_html(
									I18n::t(
										'page'
									)
								);
								?>

								<?php
								echo esc_html(
									(string) $currentPage
								);
								?>

								/

								<?php
								echo esc_html(
									(string) $totalPages
								);
								?>
							</span>

							<span
								class="pagination-links"
								style="margin-inline-start:12px;"
							>
								<?php
								if (
									$currentPage > 1
								) :
									?>
									<a
										class="button"
										href="
										<?php
										echo esc_url(
											add_query_arg(
												array(
													'page' =>
														'gmpro-stats',
													'paged' =>
														$currentPage -
														1,
												),
												admin_url(
													'admin.php'
												)
											)
										);
										?>
										"
									>
										<?php
										echo esc_html(
											I18n::t(
												'previous'
											)
										);
										?>
									</a>
								<?php endif; ?>

								<?php
								if (
									$currentPage <
									$totalPages
								) :
									?>
									<a
										class="button"
										href="
										<?php
										echo esc_url(
											add_query_arg(
												array(
													'page' =>
														'gmpro-stats',
													'paged' =>
														$currentPage +
														1,
												),
												admin_url(
													'admin.php'
												)
											)
										);
										?>
										"
									>
										<?php
										echo esc_html(
											I18n::t(
												'next'
											)
										);
										?>
									</a>
								<?php endif; ?>
							</span>
						</div>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function save(
		array $current
	): array {
		$input =
			isset(
				$_POST['gmpro_settings']
			) &&
			is_array(
				$_POST['gmpro_settings']
			)
				? wp_unslash(
					$_POST['gmpro_settings']
				)
				: array();

		$defaults =
			Plugin::default_settings();

		$formats =
			isset(
				$input['allowed_formats']
			) &&
			is_array(
				$input['allowed_formats']
			)
				? array_map(
					'sanitize_key',
					$input['allowed_formats']
				)
				: array();

		$formats = array_values(
			array_intersect(
				$formats,
				array_keys(
					Plugin::allowed_format_map()
				)
			)
		);

		if ( array() === $formats ) {
			$formats = array(
				'jpg',
				'jpeg',
				'png',
			);
		}

		$accessMode = isset(
			$input['access_mode']
		)
			? sanitize_key(
				(string) $input['access_mode']
			)
			: 'both';

		if (
			! in_array(
				$accessMode,
				array(
					'both',
					'logged_in',
					'visitors',
				),
				true
			)
		) {
			$accessMode = 'both';
		}

		$uploadMode = isset(
			$input['upload_mode']
		)
			? sanitize_key(
				(string) $input['upload_mode']
			)
			: 'generate';

		if (
			! in_array(
				$uploadMode,
				array(
					'generate',
					'immediate',
				),
				true
			)
		) {
			$uploadMode =
				'generate';
		}

		$frameLayout = isset(
			$input['frame_layout']
		)
			? sanitize_key(
				(string) $input['frame_layout']
			)
			: 'grid';

		if (
			! in_array(
				$frameLayout,
				array(
					'grid',
					'slider',
				),
				true
			)
		) {
			$frameLayout = 'grid';
		}

		$framesPerRow = max(
			1,
			min(
				3,
				(int) (
					$input['frames_per_row'] ?? 3
				)
			)
		);

		$pluginThemeVariant =
			isset(
				$input['plugin_theme_variant']
			)
				? sanitize_key(
					(string) $input['plugin_theme_variant']
				)
				: 'light';

		if (
			! in_array(
				$pluginThemeVariant,
				array(
					'light',
					'dark',
				),
				true
			)
		) {
			$pluginThemeVariant =
				'light';
		}

		$recaptchaSite =
			sanitize_text_field(
				(string) (
					$input['recaptcha_site_key'] ?? ''
				)
			);

		$recaptchaSecret =
			(string) (
				$current['recaptcha_secret_key'] ?? ''
			);

		if (
			! empty(
				$input['remove_recaptcha_secret']
			)
		) {
			$recaptchaSite   = '';
			$recaptchaSecret = '';
		} elseif (
			isset(
				$input['recaptcha_secret_key']
			) &&
			'' !== trim(
				(string) $input['recaptcha_secret_key']
			)
		) {
			$recaptchaSecret =
				sanitize_text_field(
					(string) $input['recaptcha_secret_key']
				);
		}

		if (
			( '' === $recaptchaSite ) !==
			( '' === $recaptchaSecret )
		) {
			return array(
				'settings' => $current,
				'error'    => I18n::t(
					'recaptcha_keys_required_together'
				),
			);
		}

		$saved = array(
			'access_mode'              =>
				$accessMode,

			'upload_mode'              =>
				$uploadMode,

			'max_images'               => max(
				2,
				min(
					30,
					(int) (
						$input['max_images'] ??
						$current['max_images']
					)
				)
			),

			'allowed_formats'          =>
				$formats,

			'max_file_size_mb'         =>
				max(
					1,
					min(
						20,
						(int) (
							$input['max_file_size_mb'] ??
							$current['max_file_size_mb']
						)
					)
				),

			'max_image_width'          =>
				max(
					100,
					min(
						10000,
						(int) (
							$input['max_image_width'] ??
							$current['max_image_width']
						)
					)
				),

			'max_image_height'         =>
				max(
					100,
					min(
						10000,
						(int) (
							$input['max_image_height'] ??
							$current['max_image_height']
						)
					)
				),

			'max_total_pixels'         =>
				max(
					1000000,
					min(
						50000000,
						(int) round(
							(float) (
								$input['max_total_megapixels'] ??
								(
									(int) $current['max_total_pixels'] /
									1000000
								)
							) *
							1000000
						)
					)
				),

			'max_interval_ms'          =>
				max(
					100,
					min(
						60000,
						(int) round(
							(float) (
								$input['max_interval_seconds'] ??
								(
									(int) $current['max_interval_ms'] /
									1000
								)
							) *
							1000
						)
					)
				),

			'randomize_temp_filenames' =>
				! empty(
					$input['randomize_temp_filenames']
				)
					? 1
					: 0,

			'logged_in_daily_limit'    =>
				max(
					1,
					min(
						10000,
						(int) (
							$input['logged_in_daily_limit'] ??
							$current['logged_in_daily_limit']
						)
					)
				),

			'visitor_daily_limit'      =>
				max(
					1,
					min(
						10000,
						(int) (
							$input['visitor_daily_limit'] ??
							$current['visitor_daily_limit']
						)
					)
				),

			'recaptcha_site_key'       =>
				$recaptchaSite,

			'recaptcha_secret_key'     =>
				$recaptchaSecret,

			'store_gifs'               =>
				! empty(
					$input['store_gifs']
				)
					? 1
					: 0,

			'frame_layout'             =>
				$frameLayout,

			'frames_per_row'           =>
				$framesPerRow,

			'plugin_theme_variant'     =>
				$pluginThemeVariant,

			'light_background_color'   =>
				self::sanitize_color(
					(string) (
						$input['light_background_color'] ?? ''
					),
					(string) $defaults['light_background_color']
				),

			'light_text_color'         =>
				self::sanitize_color(
					(string) (
						$input['light_text_color'] ?? ''
					),
					(string) $defaults['light_text_color']
				),

			'light_button_color'       =>
				self::sanitize_color(
					(string) (
						$input['light_button_color'] ?? ''
					),
					(string) $defaults['light_button_color']
				),

			'dark_background_color'    =>
				self::sanitize_color(
					(string) (
						$input['dark_background_color'] ?? ''
					),
					(string) $defaults['dark_background_color']
				),

			'dark_text_color'          =>
				self::sanitize_color(
					(string) (
						$input['dark_text_color'] ?? ''
					),
					(string) $defaults['dark_text_color']
				),

			'dark_button_color'        =>
				self::sanitize_color(
					(string) (
						$input['dark_button_color'] ?? ''
					),
					(string) $defaults['dark_button_color']
				),
		);

		update_option(
			Plugin::OPTION_NAME,
			$saved
		);

		return array(
			'settings' =>
				Plugin::get_settings(),
			'error'    => '',
		);
	}

	private static function sanitize_color(
		string $color,
		string $fallback
	): string {
		$sanitized =
			sanitize_hex_color(
				$color
			);

		return is_string( $sanitized )
			? $sanitized
			: $fallback;
	}
}