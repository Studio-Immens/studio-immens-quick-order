<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

function SIQO_manage_table( $embedded = false ){

    if ( ! $embedded ) {
        do_action( 'siqo_manage_tables_page_head' );
    }

    $tavoli = get_posts( array(
        'numberposts'      => 100,
        'orderby'          => 'title',
        'order'            => 'ASC',
        'post_type'        => 'siqo_tables',
    ) );

    /* Tavolo 1, Tavolo 2, … Tavolo 10 (non 1, 10, 11, 2). */
    if ( function_exists( 'siqo_sort_tables_natural' ) ) {
        $tavoli = siqo_sort_tables_natural( $tavoli );
    }

    $settings_page_id = get_the_ID();
    if ( $embedded ) {
        $settings_page = get_page_by_path( 'manage-tables' );
        if ( $settings_page ) {
            $settings_page_id = $settings_page->ID;
        }
    }

    $settings = SIQO_get_meta( 'setting_page_id' . $settings_page_id );
    if ( isset($settings) && $settings != null ) {
        $settings = json_decode($settings);
    }
    
    $nonce = wp_create_nonce( 'SIQO_insert_post_ajax_nonce' );
    echo '<input type="hidden" id="_siqononce_insert_post_ajax_nonce" name="_siqononce_insert_post_ajax_nonce" data-plan-nonce value="'.esc_attr($nonce).'" />';
    
    if ( function_exists( 'SIQO_get_settings_head_manage_tables' ) ) {
        SIQO_get_settings_head_manage_tables();
    } elseif ( function_exists( 'SIQO_get_settings_head_manage_tables' ) ) {
        SIQO_get_settings_head_manage_tables();
    }

    // $tavoli_info = FO_get_all_tables_by_status_last();
    // SIQO_debug($tavoli_info);
    if ( ! $embedded ) {
        if (isset($settings->showQR) && $settings->showQR == 'yes' ) {
            echo SIQO_create_post_QR_code(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Safe renderer output.
        }

        if (isset($settings->showHead) && $settings->showHead == 'no' ) {
            siqo_add_inline_js( "jQuery(window).on('load', function() { jQuery('header').not('.siqo-app-header').css('display','none'); });" );
        }

        if (isset($settings->showFoot) && $settings->showFoot == 'no' ) {
            siqo_add_inline_js( "jQuery(window).on('load', function() { jQuery('footer').not('.siqo-story-foot').css('display','none'); });" );
        }

        if (isset($settings->OverColor) && $settings->OverColor == 'yes' && isset($settings->EXTCss) && $settings->EXTCss != '' ) {
            siqo_add_inline_css( esc_attr( $settings->EXTCss ) . '{background-color:' . esc_attr( $settings->BGColor ) . '!important;color:' . esc_attr( $settings->TextColor ) . '!important;}' );
        }
    }
?>
<div id="SIQO_Front_Content" class="<?php echo $embedded ? 'siqo-embed' : ''; ?>">
    <?php wp_print_inline_script_tag( "document.documentElement.classList.add('siqo-operator-mode');" ); ?>
    <?php if ( ! $embedded ) : ?>
        <?php $siqo_brand = SIQO_Management::get_brand(); ?>
        <header class="siqo-app-header">
            <div class="siqo-brand">
                <?php if ( ! empty( $siqo_brand['logo'] ) ) : ?>
                    <img class="siqo-brand-logo" src="<?php echo esc_url( $siqo_brand['logo'] ); ?>" alt="">
                <?php else : ?>
                    <span class="siqo-brand-mark" aria-hidden="true"><?php echo esc_html( mb_substr( $siqo_brand['name'], 0, 1 ) ); ?></span>
                <?php endif; ?>
                <div class="siqo-brand-text">
                    <strong><?php echo esc_html( $siqo_brand['name'] ); ?></strong>
                    <span><?php esc_html_e( 'Gestione tavoli', 'studio-immens-quick-order' ); ?></span>
                </div>
            </div>
            <div class="siqo-summary" aria-live="polite" aria-label="Stato tavoli">
                <span class="siqo-summary-item siqo-summary-item--free"><span class="siqo-summary-dot" aria-hidden="true"></span><b class="siqo-count-free">0</b><span class="siqo-summary-label">liberi</span></span>
                <span class="siqo-summary-item siqo-summary-item--busy"><span class="siqo-summary-dot" aria-hidden="true"></span><b class="siqo-count-busy">0</b><span class="siqo-summary-label">occupati</span></span>
            </div>
            <div class="siqo-app-actions">
                <button type="button" class="siqo-app-btn" onclick="window.location.reload()">
                    <span class="dashicons dashicons-update" aria-hidden="true"></span>
                    <span class="siqo-btn-label">Aggiorna</span>
                </button>
                <a class="siqo-app-btn siqo-app-btn--logout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">
                    <span class="dashicons dashicons-exit" aria-hidden="true"></span>
                    <span class="siqo-btn-label">Esci</span>
                </a>
            </div>
        </header>
        <?php
        if (function_exists('FOP_tab_status_bar')){FOP_tab_status_bar();}

        if (function_exists('FOP_tab_Statistics_section')){
            FOP_tab_Statistics_section();
        }

        $settings_section = function_exists('SIQOP_tab_Settings_section') ? 'SIQOP_tab_Settings_section' : (function_exists('FOP_tab_Settings_section') ? 'FOP_tab_Settings_section' : '');
        if ($settings_section){
            call_user_func($settings_section, $tavoli);
        ?>
        <div class="fo_button fo_show_settings" onclick="SIQO_settings_show();">
            <span class="dashicons dashicons-admin-settings" style="width:40px;height:40px;font-size:40px;"></span>
        </div>

        <?php }?>
    <?php endif; ?>

    <?php if ( ! empty( $tavoli ) ) : ?>
        <?php
        /*
         * Pagina operatore: barra con tutti i tavoli e il loro stato di apertura,
         * sopra la mappa così è sempre a portata di mano.
         * Nella vista gestione la barra è già renderizzata dalla shell.
         */
        if ( ! $embedded && function_exists( 'siqo_table_session_render_bar' ) ) {
            echo '<div class="siqo-operator-session">';
            echo wp_kses( siqo_table_session_render_bar( true ), siqo_allowed_html() );
            echo '</div>';
        }
        ?>
        <?php
        /*
         * La toolbar è INDIPENDENTE dalla vista.
         *
         * Deve restare visibile sia in griglia sia in disposizione, e anche in
         * schermo intero. Per questo vive fuori da .siqo-plan-area (che viene
         * nascosta in vista griglia) e, quando si entra in fullscreen, viene
         * spostata dentro lo stage dal JS: il browser renderizza solo
         * l'elemento a schermo intero e i suoi discendenti.
         */
        ?>
        <div class="siqo-plan-toolbar" data-plan-toolbar>
            <div class="siqo-plan-switch" role="group" aria-label="<?php esc_attr_e( 'Vista tavoli', 'studio-immens-quick-order' ); ?>">
                <button type="button" class="is-active" data-plan-view="grid" aria-pressed="true"><?php esc_html_e( 'Griglia', 'studio-immens-quick-order' ); ?></button>
                <button type="button" data-plan-view="plan" aria-pressed="false"><?php esc_html_e( 'Disposizione', 'studio-immens-quick-order' ); ?></button>
            </div>
            <?php
            /*
             * "Gestisci" e "Ricarica" servono in QUALUNQUE vista: dal manager si
             * creano piani/zone/tavoli anche partendo dalla griglia. Restano
             * quindi fuori dal gruppo is-plan-only. Solo Modifica e zoom
             * appartengono alla mappa.
             */
            ?>
            <button type="button" class="siqo-plan-manage" data-plan-manage aria-expanded="false" aria-controls="siqo-plan-manager"><?php esc_html_e( 'Gestisci', 'studio-immens-quick-order' ); ?></button>
            <button type="button" data-plan-reload title="<?php esc_attr_e( 'Ricarica disposizione', 'studio-immens-quick-order' ); ?>"><?php esc_html_e( 'Ricarica', 'studio-immens-quick-order' ); ?></button>
            <button type="button" class="siqo-plan-free-all" onclick="siqo_clear_all_tables()" title="<?php esc_attr_e( 'Libera tutti i tavoli', 'studio-immens-quick-order' ); ?>"><?php esc_html_e( 'Libera tutti', 'studio-immens-quick-order' ); ?></button>
            <?php if ( class_exists( 'SIQO_Delivery' ) ) : ?>
                <button type="button" class="siqo-plan-new-delivery" onclick="SIQO_delivery_order_open()" title="<?php esc_attr_e( 'Crea un ordine delivery o asporto', 'studio-immens-quick-order' ); ?>"><?php esc_html_e( 'Nuovo delivery', 'studio-immens-quick-order' ); ?></button>
            <?php endif; ?>
            <label class="siqo-plan-cols">
                <span><?php esc_html_e( 'Colonne', 'studio-immens-quick-order' ); ?></span>
                <select data-plan-cols aria-label="<?php esc_attr_e( 'Numero di colonne della griglia', 'studio-immens-quick-order' ); ?>">
                    <option value="3">3</option>
                    <option value="4">4</option>
                    <option value="5">5</option>
                    <option value="6">6</option>
                </select>
            </label>
            <div class="siqo-plan-map-controls" data-plan-map-controls>
                <button type="button" class="siqo-plan-edit" data-plan-edit aria-pressed="false" title="<?php esc_attr_e( 'Modifica disposizione', 'studio-immens-quick-order' ); ?>"><?php esc_html_e( 'Modifica', 'studio-immens-quick-order' ); ?></button>
                <div class="siqo-plan-zoom" role="group" aria-label="<?php esc_attr_e( 'Zoom', 'studio-immens-quick-order' ); ?>">
                    <button type="button" data-plan-zoom="out" aria-label="<?php esc_attr_e( 'Riduci zoom', 'studio-immens-quick-order' ); ?>">&minus;</button>
                    <span data-plan-zoom-value>100%</span>
                    <button type="button" data-plan-zoom="in" aria-label="<?php esc_attr_e( 'Aumenta zoom', 'studio-immens-quick-order' ); ?>">+</button>
                    <button type="button" data-plan-zoom="fit"><?php esc_html_e( 'Adatta', 'studio-immens-quick-order' ); ?></button>
                </div>
                <?php
                /*
                 * Qui c'era "Mappa intera" (Fullscreen API sullo stage). Duplicava
                 * il pulsante "Schermo intero" della barra di stato, che è più
                 * comprensivo perché mette a tutto schermo l'intero gestionale:
                 * resta solo quello. La logica di questa toolbar, in fullscreen,
                 * continua a funzionare perché si aggancia agli eventi del
                 * browser, non al pulsante.
                 */
                ?>
            </div>
            <?php
            /*
             * Lo status resta FUORI dal gruppo mappa: anche creando un tavolo
             * dalla griglia il messaggio ("Tavolo creato", errori) deve vedersi.
             */
            ?>
            <span class="siqo-plan-status" data-plan-status aria-live="polite"></span>
            <div class="siqo-plan-tabs" data-plan-tabs role="tablist" aria-label="<?php esc_attr_e( 'Piani', 'studio-immens-quick-order' ); ?>"></div>
            <p class="siqo-plan-hint" data-plan-hint hidden><?php esc_html_e( 'Modifica da computer o tablet', 'studio-immens-quick-order' ); ?></p>
        </div>
        <div class="siqo-plan-area" data-plan-area role="region" aria-label="<?php esc_attr_e( 'Disposizione tavoli', 'studio-immens-quick-order' ); ?>" hidden>
        <div class="siqo-plan-stage" data-plan-stage>
                <div class="siqo-plan-canvas" id="siqo-plan-canvas" data-plan-canvas role="tabpanel" tabindex="-1">
                    <div class="siqo-plan-zones" data-plan-zones></div>
                </div>
            </div>
        </div>
        <div class="siqo-plan-inspector" data-plan-inspector role="dialog" aria-modal="false" aria-label="<?php esc_attr_e( 'Proprietà elemento', 'studio-immens-quick-order' ); ?>" hidden></div>
        <div class="siqo-plan-manager" id="siqo-plan-manager" data-plan-manager role="dialog" aria-modal="false" aria-labelledby="siqo-plan-manager-title" hidden></div>
        <input type="file" accept="image/jpeg,image/png,image/webp" data-plan-file hidden>
    <?php endif; ?>

    <?php
    ?>
    <div class="FO_table_grid" data-plan-grid>
        <div class="FOloadingMessage FOloadingCardPublic FOloadingCardPublicMain tab_fix_load" style="display:none;">
            <span style="animation: fospin 1s infinite;font-size:120px;width:120px;height:120px;" class="dashicons dashicons-update"></span>
        </div>
        
        <?php 

        foreach ( $tavoli as $key => $tavolo ) {
        $zone = get_the_terms( $tavolo->ID, 'siqo_zones' );
        if ( is_wp_error( $zone ) ) {
            $zone = false;
        }
        $macro_status = get_the_terms( $tavolo->ID, 'siqo_table_status' );
        if ( is_wp_error( $macro_status ) ) {
            $macro_status = false;
        }
        $status = SIQO_get_meta( 'status_table_'.$tavolo->ID );
        if ( $status === '' || $status === null || $status === false ) {
            $status = 0;
        }
        $plan_position = get_post_meta( $tavolo->ID, '_siqo_plan_position', true );
        $plan_x = isset( $plan_position['x'] ) ? absint( $plan_position['x'] ) : 40 + ( $key % 4 ) * 220;
        $plan_y = isset( $plan_position['y'] ) ? absint( $plan_position['y'] ) : 40 + intdiv( $key, 4 ) * 160;
        $plan_w = isset( $plan_position['w'] ) ? absint( $plan_position['w'] ) : 180;
        $plan_h = isset( $plan_position['h'] ) ? absint( $plan_position['h'] ) : 120;
        $plan_floor = SIQO_Plan_Layout::table_floor( $tavolo->ID );
        $plan_zone = SIQO_Plan_Layout::table_zone( $tavolo->ID );
        $plan_shape = get_post_meta( $tavolo->ID, '_siqo_plan_shape', true );
        $plan_shape = in_array( $plan_shape, array( 'rect', 'square', 'round', 'oval', 'hexagon', 'triangle' ), true ) ? $plan_shape : 'rect';
        $plan_seats = (int) get_post_meta( $tavolo->ID, '_siqo_plan_seats', true );
        $session_active = class_exists( 'SIQO_Table_Sessions' ) ? SIQO_Table_Sessions::is_active( $tavolo->ID ) : false;
        $session_label  = $session_active ? __( 'Aperto', 'studio-immens-quick-order' ) : __( 'Chiuso', 'studio-immens-quick-order' );
        // SIQO_debug($status);
        if ( $macro_status != false ) {
            if ($macro_status[0]->name == 'Libero' || $macro_status[0]->name == 'Aperto' || $macro_status[0]->name == 'Open') {
                $tab_check = true;
            } else{
                $tab_check = false;
            }
        } else { $tab_check = true;}
        if ( $tab_check ) {
            if ($status == 0) {
                $Style = 'background-color:var(--fo-tab-1);';$status_string = __( 'Libero', 'studio-immens-quick-order' );
            } elseif ($status == 1) {
                $Style = 'background-color:var(--fo-tab-2);';$status_string = __( 'Occupato', 'studio-immens-quick-order' );
            } elseif ($status == 2) {
                $Style = 'background-color:yellow;';$status_string = __( 'Da incassare', 'studio-immens-quick-order' );
            } else{
                $Style = 'background-color:var(--fo-bg4-color);';$status_string = '';
            }
        } else{
            $Style = 'background-color:var(--fo-bg4-color);';$status_string = '';
        }

        $merged_into = (int) get_post_meta( $tavolo->ID, '_siqo_merged_into', true );
        if ( $merged_into ) {
            $status        = 1;
            $status_string = sprintf(
                /* translators: %s: primary table name. */
                __( 'Unito a %s', 'studio-immens-quick-order' ),
                get_the_title( $merged_into )
            );
        }
        $merged_children = get_posts(
            array(
                'post_type'      => 'siqo_tables',
                'post_status'    => 'publish',
                'posts_per_page' => 20,
                'fields'         => 'ids',
                'meta_key'       => '_siqo_merged_into',
                'meta_value'     => $tavolo->ID,
            )
        );
        $merged_group_label = '';
        if ( ! empty( $merged_children ) ) {
            $merged_names = array();
            foreach ( $merged_children as $merged_child_id ) {
                $merged_names[] = get_the_title( $merged_child_id );
            }
            $merged_group_label = sprintf(
                /* translators: %s: secondary table names. */
                __( 'Gruppo con %s', 'studio-immens-quick-order' ),
                implode( ', ', $merged_names )
            );
        } elseif ( $merged_into ) {
            $merged_group_label = __( 'Conto condiviso', 'studio-immens-quick-order' );
        }
            // $tab_info = FO_get_table_by_table_id_status_last($tavolo->ID);
            // SIQO_debug( $tab_info);
            ?>
            <div class="fo_table_cell relative" fotable="<?php echo esc_attr($tavolo->post_title);?>" fo_tableid="<?php echo esc_attr($tavolo->ID);?>" fotable_status="<?php echo esc_attr($status);?>" style="<?php echo esc_attr($Style);?>" onclick="SIQO_tab_Card_show( this )" table_start_time="" table_last_update="" table_orders="" table_info="" table_receipt="" table_other="" table_totals="" table_end_time="" table_table_tableid="" data-plan-id="<?php echo esc_attr($tavolo->ID);?>" data-plan-x="<?php echo esc_attr($plan_x);?>" data-plan-y="<?php echo esc_attr($plan_y);?>" data-plan-w="<?php echo esc_attr($plan_w);?>" data-plan-h="<?php echo esc_attr($plan_h);?>" data-plan-floor="<?php echo esc_attr($plan_floor);?>" data-plan-zone="<?php echo esc_attr($plan_zone);?>" data-plan-shape="<?php echo esc_attr($plan_shape);?>" data-plan-seats="<?php echo esc_attr($plan_seats);?>" data-table-name="<?php echo esc_attr($tavolo->post_title);?>" data-table-status-label="<?php echo esc_attr($status_string);?>" data-merged-into="<?php echo esc_attr( $merged_into ? $merged_into : 0 ); ?>" data-session-active="<?php echo $session_active ? '1' : '0'; ?>" data-session-open-label="<?php esc_attr_e( 'Aperto', 'studio-immens-quick-order' ); ?>" data-session-closed-label="<?php esc_attr_e( 'Chiuso', 'studio-immens-quick-order' ); ?>">

                <span class="fo_tab_notify" fo_not_counter="" onclick="" style="display:none;">0</span>
                
                <div class="fo_tab_abs_info" style="display: none;" onclick="" >
                    <span class="dashicons dashicons-info"></span>
                </div>
                
                <div class="FOloadingTable" style="display:none;">
                    <span style="animation: fospin 1s infinite;font-size:120px;width:120px;height:120px;" class="dashicons dashicons-update"></span>
                </div>
                <h6> <?php echo esc_attr($tavolo->post_title);?> </h6>
                <?php if ( $zone != false ) {
                foreach ($zone as $k => $zona) { ?>
                    <strong> <?php echo esc_attr($zona->name);?> </strong>
                <?php } } ?>
                <p class="fo_status_string"> <?php echo esc_attr($status_string);?> </p>
                <?php
                /*
                 * Sedie del tavolo: numero reale configurato nella pianta.
                 * Le sedie piene indicano i coperti applicati al conto, così
                 * l'operatore vede a colpo d'occhio quanti posti sono occupati.
                 * Il piccolo stepper permette di correggere il numero di sedie
                 * direttamente dalla griglia, senza aprire il tavolo.
                 */
                $siqo_seats = (int) get_post_meta( $tavolo->ID, '_siqo_plan_seats', true );
                $siqo_cover_covers = (int) get_post_meta( $tavolo->ID, '_siqo_cover_covers', true );
                ?>
                <div class="fo_table_seats_row">
                    <?php if ( $siqo_seats > 0 ) : ?>
                        <span class="fo_table_seats" title="<?php echo esc_attr( sprintf( _n( '%d sedia', '%d sedie', $siqo_seats, 'studio-immens-quick-order' ), $siqo_seats ) ); ?>" aria-label="<?php echo esc_attr( sprintf( _n( '%d sedia', '%d sedie', $siqo_seats, 'studio-immens-quick-order' ), $siqo_seats ) ); ?>">
                            <?php for ( $siqo_seat = 1; $siqo_seat <= $siqo_seats; $siqo_seat++ ) : ?>
                                <i<?php echo $siqo_seat <= $siqo_cover_covers ? ' class="is-filled"' : ''; ?>></i>
                            <?php endfor; ?>
                        </span>
                    <?php endif; ?>
                </div>
                <?php if ( $merged_group_label ) : ?>
                    <span class="fo_merged_group"><?php echo esc_html( $merged_group_label ); ?></span>
                <?php endif; ?>
                <?php if ( $session_active ) : ?>
                    <span class="fo_session_state is-open" title="<?php esc_attr_e( 'Tavolo aperto agli ordini dei clienti', 'studio-immens-quick-order' ); ?>"><?php esc_html_e( 'Ordini QR aperti', 'studio-immens-quick-order' ); ?></span>
                <?php endif; ?>

                <?php $date = new DateTime($tavolo->last_update); ?>

                <span class="fo_tab_abs_data" title="<?php esc_html_e( 'Ora e data dell\'ultima modifica', 'studio-immens-quick-order' );?>"><?php echo esc_attr(date_format($date, 'H:i:s d/m')); ?></span>
            </div>
        <?php } ?>
        <span class="siqo-plan-anchor" hidden></span>
    </div>

    <?php
    /*
     * Il pannello ordine va FUORI da .FO_table_grid.
     *
     * Era renderizzato dentro la griglia: in vista mappa la griglia ha
     * `hidden`, quindi il pannello finiva in un contenitore display:none e
     * risultava alto 0x0 — visibile a schermo solo per via della posizione
     * fissa, ma con i bottoni non cliccabili (dimensioni zero).
     */
    SIQO_flash_tab_order( $tavoli );
    ?>

    <?php if ( ! $embedded && function_exists( 'FOP_tab_Catering_section' ) ) { FOP_tab_Catering_section(); } ?>

    <?php
    /*
     * Safety net sull'overlay di caricamento.
     *
     * L'overlay è ora una barra sottile non bloccante, ma questa chiusura resta
     * come rete di sicurezza: se uno script in pagina fallisce prima di
     * richiamare fadeOut(), l'overlay non deve poter coprire la sezione.
     *
     * - il timeout corto lo toglie appena il DOM è pronto
     * - il secondo scatta solo dopo "load", senza dipendere da jQuery: se
     *   jQuery non è ancora disponibile, il primo handler fallirebbe e la
     *   barra resterebbe visibile per sempre (era il bug della sezione
     *   Gestione tavoli bloccata sul caricamento).
     */
    ?>
    <script>
    (function () {
        function siqoHideGlobalLoader() {
            var nodes = document.querySelectorAll('.FOloadingCardPublicMain');
            for (var i = 0; i < nodes.length; i++) {
                nodes[i].style.display = 'none';
            }
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', siqoHideGlobalLoader);
        } else {
            siqoHideGlobalLoader();
        }
        window.addEventListener('load', function () {
            // margine per l'ultimo fadeOut legittimo, poi chiusura forzata.
            window.setTimeout(siqoHideGlobalLoader, 2500);
        });
    })();
    </script>

    <?php if ( ! empty( $tavoli ) ) : ?>
        <?php
        $siqo_plan_floor = SIQO_Plan_Layout::table_floor( $tavoli[0]->ID );
        $siqo_plan_data  = array(
            'floor'  => $siqo_plan_floor,
            'canvas' => SIQO_Plan_Layout::floor_layout( $siqo_plan_floor ),
            'floors' => SIQO_Plan_Layout::floors(),
            'zones'  => SIQO_Plan_Layout::zones(),
        );
        ?>
        <?php wp_print_inline_script_tag( wp_json_encode( $siqo_plan_data ), array( 'id' => 'siqo-plan-data', 'type' => 'application/json' ) ); ?>
    <?php endif; ?>

</div>

<?php

}

// SIQO_manage_table();









