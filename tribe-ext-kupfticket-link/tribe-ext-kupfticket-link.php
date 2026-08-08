<?php
/**
 * Plugin Name:       The Events Calendar Extension: Kupfticket Link Button
 * Plugin URI:        none
 * Description:       Adds repeatable URL fields for Kupfticket links and renders them as buttons on the event details page.
 * Version:           1.1.0
 * Extension Class:   Tribe__Extension__Kupfticket_Link
 * Author:            Julian Duenser
 * Author URI:        none
 * License:           GPL version 3 or any later version
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       tribe-ext-kupfticket-link
 */

if (
    class_exists( 'Tribe__Extension' )
    && ! class_exists( 'Tribe__Extension__Kupfticket_Link' )
) {
    class Tribe__Extension__Kupfticket_Link extends Tribe__Extension {

        const META_KEY          = '_tribe_ext_kupfticket_entries';
        const META_SHOW_OVERVIEW = '_tribe_ext_kupfticket_show_overview';
        const META_OVERVIEW_URL  = '_tribe_ext_kupfticket_overview_url';
        const DEFAULT_OVERVIEW_URL = 'https://alpinale.at/tickets';

        public function construct() {
            $this->add_required_plugin( 'Tribe__Events__Main', '4.6' );
        }

        public function init() {
            load_plugin_textdomain( 'tribe-ext-kupfticket-link', false, basename( dirname( __FILE__ ) ) . '/languages/' );

            add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
            add_action( 'save_post_tribe_events', array( $this, 'save_meta' ), 10, 2 );
            add_action( 'tribe_events_single_event_meta_primary_section_start', array( $this, 'output_buttons' ), 5 );
            add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
        }

        public function enqueue_admin_scripts( $hook ) {
            if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
                return;
            }

            global $post;
            if ( ! $post || 'tribe_events' !== $post->post_type ) {
                return;
            }

            wp_enqueue_script( 'jquery-ui-sortable' );

            wp_enqueue_script(
                'tribe-ext-kupfticket-admin',
                plugins_url( 'js/admin-scripts.js', __FILE__ ),
                array( 'jquery', 'jquery-ui-sortable' ),
                filemtime( plugin_dir_path( __FILE__ ) . 'js/admin-scripts.js' ),
                true
            );

            wp_localize_script(
                'tribe-ext-kupfticket-admin',
                'kupfticket_vars',
                array(
                    'url_label'          => esc_html__( 'Kupfticket URL', 'tribe-ext-kupfticket-link' ),
                    'label_prefix'       => esc_html__( 'Ticket Option', 'tribe-ext-kupfticket-link' ),
                    'remove_button_text' => esc_html__( 'Remove', 'tribe-ext-kupfticket-link' ),
                    'confirm_remove'     => esc_html__( 'Are you sure you want to remove this entry?', 'tribe-ext-kupfticket-link' ),
                )
            );
        }

        public function add_meta_box() {
            add_meta_box(
                'tribe_events_kupfticket_link',
                esc_html__( 'Kupfticket Links', 'tribe-ext-kupfticket-link' ),
                array( $this, 'render_meta_box' ),
                'tribe_events',
                'normal',
                'high'
            );
        }

        public function render_meta_box( $post ) {
            wp_nonce_field( 'kupfticket_link_meta_box', 'kupfticket_link_nonce' );

            $entries = get_post_meta( $post->ID, self::META_KEY, true );

            if ( ! is_array( $entries ) || empty( $entries ) ) {
                $entries = array( array( 'url' => '', 'label' => '' ) );
            }
            ?>
            <style>
                .kupfticket-field-row {
                    border: 1px solid #ccc;
                    padding: 10px 10px 10px 14px;
                    margin-bottom: 12px;
                    background: #fdfdfd;
                    position: relative;
                }
                .kupfticket-field-row .remove-kupfticket-row {
                    position: absolute;
                    right: 6px;
                    top: 6px;
                    border: 0;
                    background: transparent;
                    padding: 2px;
                    color: #b32d2e;
                    cursor: pointer;
                    line-height: 1;
                }
                .kupfticket-field-row .remove-kupfticket-row:hover { color: #8a2424; }
                .kupfticket-field-row .remove-kupfticket-row .dashicons {
                    font-size: 18px; width: 18px; height: 18px;
                }
                .kupfticket-row-label {
                    font-weight: 600;
                    margin: 0 0 8px;
                }
                .kupfticket-field-row .kupfticket-field {
                    margin-bottom: 6px;
                }
                .kupfticket-field-row label {
                    display: block;
                    margin-bottom: 3px;
                    font-weight: 400;
                }
                .kupfticket-field-row .sort-handle {
                    cursor: grab;
                    position: absolute;
                    left: 5px;
                    top: 10px;
                    color: #888;
                    font-size: 20px;
                    line-height: 1;
                }
                .kupfticket-field-row:hover .sort-handle { color: #555; }
                .kupfticket-row-header {
                    display: flex;
                    align-items: center;
                    margin-bottom: 8px;
                }
                .kupfticket-row-label {
                    font-weight: 600;
                    margin: 0;
                    padding-left: 30px;
                }
                .ui-sortable-placeholder {
                    border: 1px dashed #bbb;
                    background: #eee;
                    visibility: visible !important;
                    height: 80px;
                    margin-bottom: 12px;
                }
                .ui-sortable-helper {
                    background: #fff;
                    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
                }
            </style>
            <div id="kupfticket-fields-wrapper">
                <?php foreach ( $entries as $index => $entry ) : ?>
                    <div class="kupfticket-field-row">
                        <button type="button" class="remove-kupfticket-row" title="<?php esc_attr_e( 'Remove', 'tribe-ext-kupfticket-link' ); ?>">
                            <span class="dashicons dashicons-trash" aria-hidden="true"></span>
                        </button>
                        <div class="kupfticket-row-header">
                            <span class="dashicons dashicons-menu sort-handle"></span>
                            <p class="kupfticket-row-label">
                                <?php printf( esc_html__( 'Ticket Option %d', 'tribe-ext-kupfticket-link' ), $index + 1 ); ?>
                            </p>
                        </div>
                        <div class="kupfticket-field">
                            <label for="<?php echo esc_attr( self::META_KEY . '[' . $index . '][label]' ); ?>">
                                <?php esc_html_e( 'Button Label (optional)', 'tribe-ext-kupfticket-link' ); ?>
                            </label>
                            <input
                                type="text"
                                id="<?php echo esc_attr( self::META_KEY . '[' . $index . '][label]' ); ?>"
                                name="<?php echo esc_attr( self::META_KEY . '[' . $index . '][label]' ); ?>"
                                value="<?php echo esc_attr( isset( $entry['label'] ) ? $entry['label'] : '' ); ?>"
                                class="large-text"
                                placeholder="<?php esc_attr_e( 'Jetzt Ticket kaufen', 'tribe-ext-kupfticket-link' ); ?>"
                            />
                        </div>
                        <div class="kupfticket-field">
                            <label for="<?php echo esc_attr( self::META_KEY . '[' . $index . '][url]' ); ?>">
                                <?php esc_html_e( 'Kupfticket URL', 'tribe-ext-kupfticket-link' ); ?>
                            </label>
                            <input
                                type="url"
                                id="<?php echo esc_attr( self::META_KEY . '[' . $index . '][url]' ); ?>"
                                name="<?php echo esc_attr( self::META_KEY . '[' . $index . '][url]' ); ?>"
                                value="<?php echo esc_url( isset( $entry['url'] ) ? $entry['url'] : '' ); ?>"
                                class="large-text"
                                placeholder="https://kupfticket.com/..."
                            />
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <p>
                <button type="button" id="add-kupfticket-row" class="button button-primary">
                    <?php esc_html_e( 'Add Ticket Option', 'tribe-ext-kupfticket-link' ); ?>
                </button>
            </p>
            <?php
            $show_overview = get_post_meta( $post->ID, self::META_SHOW_OVERVIEW, true );
            $overview_url  = get_post_meta( $post->ID, self::META_OVERVIEW_URL, true );

            if ( '' === $show_overview ) {
                $show_overview = '1';
            }
            if ( '' === $overview_url ) {
                $overview_url = self::DEFAULT_OVERVIEW_URL;
            }
            ?>
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:8px;">
                <label for="<?php echo esc_attr( self::META_SHOW_OVERVIEW ); ?>">
                    <input
                        type="checkbox"
                        id="<?php echo esc_attr( self::META_SHOW_OVERVIEW ); ?>"
                        name="<?php echo esc_attr( self::META_SHOW_OVERVIEW ); ?>"
                        value="1"
                        <?php checked( $show_overview, '1' ); ?>
                    />
                    <?php esc_html_e( 'Show Link to ticket overview', 'tribe-ext-kupfticket-link' ); ?>
                </label>
                <label for="<?php echo esc_attr( self::META_OVERVIEW_URL ); ?>">
                    <?php esc_html_e( 'Overview URL:', 'tribe-ext-kupfticket-link' ); ?>
                </label>
                <input
                    type="url"
                    id="<?php echo esc_attr( self::META_OVERVIEW_URL ); ?>"
                    name="<?php echo esc_attr( self::META_OVERVIEW_URL ); ?>"
                    value="<?php echo esc_url( $overview_url ); ?>"
                    placeholder="<?php echo esc_attr( self::DEFAULT_OVERVIEW_URL ); ?>"
                    class="regular-text"
                />
            </div>
            <?php
        }

        public function save_meta( $post_id, $post ) {
            if ( ! isset( $_POST['kupfticket_link_nonce'] ) || ! wp_verify_nonce( $_POST['kupfticket_link_nonce'], 'kupfticket_link_meta_box' ) ) {
                return;
            }

            if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
                return;
            }

            if ( ! current_user_can( 'edit_post', $post_id ) ) {
                return;
            }

            $new_entries = array();

            if ( isset( $_POST[ self::META_KEY ] ) && is_array( $_POST[ self::META_KEY ] ) ) {
                foreach ( $_POST[ self::META_KEY ] as $entry ) {
                    $url   = isset( $entry['url'] ) ? esc_url_raw( trim( wp_unslash( $entry['url'] ) ) ) : '';
                    $label = isset( $entry['label'] ) ? sanitize_text_field( wp_unslash( $entry['label'] ) ) : '';

                    if ( ! empty( $url ) ) {
                        $new_entries[] = array(
                            'url'   => $url,
                            'label' => $label,
                        );
                    }
                }
            }

            if ( ! empty( $new_entries ) ) {
                update_post_meta( $post_id, self::META_KEY, $new_entries );
            } else {
                delete_post_meta( $post_id, self::META_KEY );
            }

            $show_overview = isset( $_POST[ self::META_SHOW_OVERVIEW ] ) ? '1' : '0';
            update_post_meta( $post_id, self::META_SHOW_OVERVIEW, $show_overview );

            $overview_url = isset( $_POST[ self::META_OVERVIEW_URL ] )
                ? esc_url_raw( trim( wp_unslash( $_POST[ self::META_OVERVIEW_URL ] ) ) )
                : '';
            update_post_meta( $post_id, self::META_OVERVIEW_URL, $overview_url ?: self::DEFAULT_OVERVIEW_URL );
        }

        public function output_buttons() {
            $entries = get_post_meta( get_the_ID(), self::META_KEY, true );

            if ( ! is_array( $entries ) || empty( $entries ) ) {
                return;
            }

            $has_content = false;
            foreach ( $entries as $entry ) {
                if ( ! empty( $entry['url'] ) ) {
                    $has_content = true;
                    break;
                }
            }

            if ( ! $has_content ) {
                return;
            }
            ?>
            <div class="tribe-ext-kupfticket-wrapper tribe-events-meta-group tribe-events-meta-group-details">
                <h3 class="tribe-events-single-section-title">
                    <?php esc_html_e( 'Tickets', 'tribe-ext-kupfticket-link' ); ?>
                </h3>
                <dl>
                    <dd>
                        <?php foreach ( $entries as $entry ) : ?>
                            <?php if ( ! empty( $entry['url'] ) ) : ?>
                                <?php
                                $label = ! empty( $entry['label'] )
                                    ? esc_html( $entry['label'] )
                                    : esc_html__( 'Jetzt Ticket kaufen', 'tribe-ext-kupfticket-link' );
                                ?>
                                <a class="kupf-button" href="<?php echo esc_url( $entry['url'] ); ?>" target="_blank" rel="noopener noreferrer">
                                    <?php echo $label; ?>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php
                        $show_overview = get_post_meta( get_the_ID(), self::META_SHOW_OVERVIEW, true );
                        $overview_url  = get_post_meta( get_the_ID(), self::META_OVERVIEW_URL, true );

                        if ( '' === $show_overview ) {
                            $show_overview = '1';
                        }
                        if ( '' === $overview_url ) {
                            $overview_url = self::DEFAULT_OVERVIEW_URL;
                        }

                        if ( '1' === $show_overview ) :
                        ?>
                        <p class="tribe-ext-ticket-overview-link">
                            <a href="<?php echo esc_url( $overview_url ); ?>" target="_blank" rel="noopener noreferrer">
                                <?php esc_html_e( 'Ticketübersicht', 'tribe-ext-kupfticket-link' ); ?>
                            </a>
                        </p>
                        <?php endif; ?>
                    </dd>
                </dl>
            </div>
            <?php
        }
    }
}
