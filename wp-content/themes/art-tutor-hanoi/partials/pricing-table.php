<?php
/**
 * Master pricing table. USD comes from data/pricing-programs.php.
 * VND is computed from the booking USD→VND rate.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

$pricing = require ATH_THEME_DIR . '/data/pricing-programs.php';

/**
 * One table cell link, or plain text when no URL is set.
 *
 * @param string $label Cell text.
 * @param string $path  Optional path or URL.
 */
$ath_pricing_cell_link = static function ( $label, $path ) {
	$url = ath_pricing_public_url( $path );
	if ( $url === '' ) {
		return esc_html( $label );
	}

	return '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
};
?>
<figure class="wp-block-table pricing-table pricing-table--master">
	<table class="courses-schedule__table pricing-table pricing-table--master">
		<thead>
			<tr>
				<th>Program</th>
				<th>Option</th>
				<th class="pricing-table__price">Price</th>
				<th>VND</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $pricing['sections'] as $section ) : ?>
				<?php
				$rows = array();
				if ( ! empty( $section['items'] ) ) {
					foreach ( $section['items'] as $item ) {
						$rows[] = array(
							'option' => (string) $item['title'],
							'price'  => (string) $item['price'],
							'url'    => (string) ( $item['url'] ?? '' ),
						);
					}
				} elseif ( ! empty( $section['price'] ) ) {
					$rows[] = array(
						'option' => 'Session fee',
						'price'  => (string) $section['price'],
						'url'    => (string) ( $section['url'] ?? '' ),
					);
				}
				$program_label = $section['num'] . '  ' . $section['title'];
				?>
				<?php foreach ( $rows as $index => $row ) : ?>
					<tr<?php echo $index === 0 ? ' class="pricing-table__section-start"' : ''; ?>>
						<?php if ( $index === 0 ) : ?>
							<td class="pricing-table__program"><?php echo $ath_pricing_cell_link( $program_label, (string) ( $section['url'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in closure. ?></td>
						<?php else : ?>
							<td></td>
						<?php endif; ?>
						<td><?php echo $ath_pricing_cell_link( $row['option'], $row['url'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in closure. ?></td>
						<td class="pricing-table__price"><?php echo esc_html( $row['price'] ); ?></td>
						<td class="pricing-table__vnd"><?php echo esc_html( ath_pricing_vnd_label( $row['price'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</tbody>
	</table>
</figure>
<div class="wp-block-group pricing-book-links is-layout-flow wp-block-group-is-layout-flow">
	<?php foreach ( $pricing['sections'] as $section ) : ?>
		<?php
		$title = (string) ( $section['title'] ?? '' );
		if ( $title === '' || ! function_exists( 'ath_book_url' ) || ! function_exists( 'ath_btn_html' ) ) {
			continue;
		}
		$labels = array(
			'Trial Art Class'  => 'Book Trial',
			'Workshops'        => 'Book Workshops',
			'Adult Classes'    => 'Book Adult',
			'Kids Classes'     => 'Book Kids',
			'Artist Residency' => 'Book Residency',
			'Home Tutoring'    => 'Book Home Tutoring',
		);
		echo ath_btn_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- builder escapes.
			$labels[ $title ] ?? ( 'Book ' . $title ),
			ath_book_url( (string) ( $section['book_tab'] ?? 'adult' ) ),
			array(
				'style' => 'cta',
				'class' => 'pricing-book-link',
			)
		);
		?>
	<?php endforeach; ?>
</div>
