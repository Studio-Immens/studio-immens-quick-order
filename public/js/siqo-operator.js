(function ($) {
    'use strict';

    var MOBILE_BP = 900;
    var refreshTimer = null;
    var cartRefreshTimer = null;
    var resizeTimer = null;
    var wasMobile = null;
    var labelsDone = false;
    var currency = new Intl.NumberFormat('it-IT', {
        style: 'currency',
        currency: 'EUR'
    });

    function installLegacyAliases() {
        var aliases = {
            FO_calc_totals: 'SIQO_calc_totals',
            FO_tab_Card_show: 'SIQO_tab_Card_show',
            FO_tab_Card_hide: 'SIQO_tab_Card_hide',
            FO_filter_tab_story: 'siqo_filter_tab_story',
            fo_filter_tab_story: 'siqo_filter_tab_story',
            FO_change_order_status: 'siqo_change_order_status',
            FO_clear_all_tables: 'siqo_clear_all_tables',
            FO_catering_show: 'SIQO_catering_show',
            FO_catering_hide: 'SIQO_catering_hide',
            FO_catering_save: 'SIQO_catering_save',
            FO_show_temp: 'SIQO_show_temp',
            fo_tab_add_product_to_order: 'siqo_tab_add_product_to_order',
            fo_tab_parse_price: 'siqo_tab_parse_price',
            fo_tab_parse_qty: 'siqo_tab_parse_qty',
            fo_tab_parse_temp: 'siqo_tab_parse_temp',
            fo_tab_parse_item_note: 'siqo_tab_parse_item_note',
            fo_tab_prod_remove: 'siqo_tab_prod_remove',
            fo_tab_hystory_space: 'siqo_tab_hystory_space',
            fo_keyboard_price: 'siqo_keyboard_price',
            fo_keyboard_qty_value: 'siqo_keyboard_qty_value',
            fo_tab_price_ac: 'siqo_tab_price_ac',
            fo_tab_price_default: 'siqo_tab_price_default',
            fo_tab_price_del: 'siqo_tab_price_del',
            fo_change_order_status: 'siqo_change_order_status',
            fo_clear_all_tables: 'siqo_clear_all_tables',
            Show_FO_Front_Float: 'Show_SIQO_Front_Float',
            Hide_FO_Front_Float: 'Hide_SIQO_Front_Float',
            fop_show_order_info_tab: 'SIQOP_show_order_info_tab',
            fop_hide_order_info_tab: 'SIQOP_hide_order_info_tab',
            fop_stat_update: 'SIQOP_stat_update'
        };

        Object.keys(aliases).forEach(function (legacy) {
            var modern = aliases[legacy];
            if (typeof window[legacy] === 'undefined' && typeof window[modern] === 'function') {
                window[legacy] = window[modern];
            }
        });
    }

    installLegacyAliases();

    function isMobile() {
        return window.matchMedia('(max-width: ' + MOBILE_BP + 'px)').matches;
    }

    function text(value) {
        return $.trim(String(value == null ? '' : value));
    }

    function number(value) {
        var parsed = parseFloat(String(value == null ? '' : value).replace(',', '.'));
        return isNaN(parsed) ? 0 : parsed;
    }

    function statusLabel(status) {
        if (status === '1') {
            return 'Occupato';
        }
        if (status === '2') {
            return 'Da incassare';
        }
        return 'Libero';
    }

    function defaultStatuses() {
        $('#SIQO_Front_Content .fo_table_cell').each(function () {
            var $card = $(this);
            var status = text($card.attr('fotable_status'));

            if (status === '' || status === 'null' || status === 'undefined') {
                status = '0';
                $card.attr('fotable_status', '0');
            }

            var $status = $card.find('.fo_status_string').first();
            if ($status.length && text($status.text()) === '') {
                $status.text(statusLabel(status));
            }

            var tableName = text($card.attr('fotable')) || text($card.find('h6').first().text()) || 'Tavolo';
            $card.attr({
                role: 'button',
                tabindex: '0',
                'aria-label': 'Apri ' + tableName + ', ' + (text($status.text()) || statusLabel(status))
            });
        });
    }

    function updateSummary() {
        var free = 0;
        var busy = 0;

        $('#SIQO_Front_Content .fo_table_cell').each(function () {
            var status = text($(this).attr('fotable_status'));
            if (status === '1' || status === '2') {
                busy += 1;
            } else {
                free += 1;
            }
        });

        $('.siqo-count-free').text(free);
        $('.siqo-count-busy').text(busy);
    }

    function updateCartRows() {
        var totalQty = 0;
        var $cart = $('#SIQO_Front_Content .fo_column_riepilogo');
        var $items = $cart.find('.fo_tab_prod');

        $items.each(function () {
            var $item = $(this);
            var qty = number($item.find('[fo_tab_target="qty"]').first().val());
            var price = number($item.find('[fo_tab_target="price"]').first().val());

            if (qty <= 0) {
                qty = 1;
            }
            if (price <= 0) {
                price = number($item.attr('foprodtot'));
            }

            totalQty += qty;
            /*
             * La riga mostra "2× · <prezzo unitario>".
             *
             * Prima `data-price-label` conteneva `price * qty`: modificando la
             * quantità il prezzo accanto all'articolo raddoppiava/triplicava,
             * come se fosse il totale riga. Qui deve restare il prezzo
             * UNITARIO; la moltiplicazione la mostra il totale del riepilogo.
             */
            $item.attr({
                'data-qty-label': qty + '×',
                'data-price-label': currency.format(price)
            });

            var itemNote = text($item.find('[fo_tab_target="item_note"]').first().val());
            var $note = $item.find('.siqo-cart-item-note');

            /*
             * Riepilogo leggibile a colpo d'occhio.
             *
             * Prima il carrello mostrava SOLO le modifiche, e su una riga sola
             * troncata: per sapere se un articolo aveva note, temperatura,
             * opzioni o ingredienti cambiati bisognava aprirlo uno per uno.
             * Qui si raccolgono tutte le voci e si scrivono su righe separate.
             */
            var righe = [];
            if (itemNote !== '') {
                righe.push('Modifiche: ' + itemNote);
            }

            var itemNota = text($item.find('[fo_tab_target="note"]').first().val());
            if (itemNota !== '') {
                righe.push('Note: ' + itemNota);
            }

            var temperatura = text($item.find('[fo_tab_target="Temperature"]').first().val());
            if (temperatura !== '') {
                righe.push('Temperatura: ' + temperatura);
            }

            var opzioni = text($item.find('[fo_tab_target="options"]').first().val());
            if (opzioni !== '') {
                righe.push('Opzioni: ' + opzioni.split(',').join(', '));
            }

            /* Varianti: gli input nascosti portano `nome | valore`. */
            var varianti = [];
            $item.find('[fo_tab_target="variante"]').each(function () {
                var v = text($(this).val());
                if (v !== '') {
                    varianti.push(v.replace(' | ', ': '));
                }
            });
            if (varianti.length) {
                righe.push('Variante: ' + varianti.join(', '));
            }

            if (righe.length) {
                if (!$note.length) {
                    $note = $('<span class="siqo-cart-item-note"></span>').appendTo($item);
                }
                $note.empty();
                righe.forEach(function (riga) {
                    $('<span class="siqo-cart-item-note-row"></span>').text(riga).appendTo($note);
                });
                $item.addClass('has-item-note');
            } else {
                $note.remove();
                $item.removeClass('has-item-note');
            }
        });

        $cart.toggleClass('siqo-cart-empty', $items.length === 0);

        var total = text($cart.find('.fo_tab_tool_total strong').first().text());
        if (total === '' || total === '-') {
            total = currency.format(0);
        }

        $('.siqo-footer-count').text(totalQty === 1 ? '1 articolo' : totalQty + ' articoli');
        $('.siqo-footer-total').text(total);

        return totalQty;
    }

    function updatePayButtonState() {
        var $pay = $('.FO_flash_tab_footer .fo_button_fix[onclick*="SIQO_tab_go_order"]');
        var empty = $('#SIQO_Front_Content .fo_column_riepilogo').hasClass('siqo-cart-empty');

        $pay.toggleClass('siqo-pay-disabled', empty).attr('aria-disabled', empty ? 'true' : 'false');
        if (empty) {
            $pay.attr('title', 'Aggiungi almeno un articolo');
        } else {
            $pay.removeAttr('title');
        }
    }

    /*
     * Toccando "Avvia ordine" a carrello vuoto il tocco veniva ignorato in
     * silenzio: sembrava che gli ordini non funzionassero. Ora il motivo
     * compare sotto la barra per qualche secondo.
     */
    var cartHintTimer = null;
    function showCartHint() {
        var footer = document.querySelector('.FO_flash_tab_footer');
        if (!footer) {
            return;
        }

        var hint = footer.querySelector('.siqo-footer-hint');
        if (!hint) {
            hint = document.createElement('p');
            hint.className = 'siqo-footer-hint';
            footer.appendChild(hint);
        }

        hint.textContent = 'Aggiungi almeno un articolo: tocca un prodotto dal menu.';
        hint.classList.add('is-visible');

        if (cartHintTimer) {
            window.clearTimeout(cartHintTimer);
        }
        cartHintTimer = window.setTimeout(function () {
            hint.classList.remove('is-visible');
        }, 3200);
    }

    function updateVariantState() {
        var $col = $('#SIQO_Front_Content .fo_tab_col_2');
        if (!$col.length) {
            return;
        }

        var actual = text($('#SIQO_Front_Content .fo_actual_prod').text());
        $col.toggleClass('siqo-variants-empty', actual === '');
    }

    function normalizeQtyLabel() {
        $('#SIQO_Front_Content .fo_tab_col_2 .FO_flash_tab_qty').each(function () {
            $(this).contents().each(function () {
                if (this.nodeType === 3 && /Quantit/i.test(this.nodeValue)) {
                    this.nodeValue = 'Quantità ';
                }
            });
        });
    }

    function normalizeMetaLabels() {
        $('#SIQO_Front_Content .siqo-sheet-head strong, #SIQO_Front_Content .fo_tab_col_2 .fovariant > strong').each(function () {
            var current = text($(this).text());
            if (/^varianti/i.test(current)) {
                $(this).text('Varianti e quantità');
            } else if (/^siqo_temperatures$/i.test(current)) {
                $(this).text('Temperatura');
            } else if (/^opzione$/i.test(current)) {
                $(this).text('Opzione');
            }
        });
    }

    function normalizeCartTotal() {
        $('#SIQO_Front_Content .fo_column_riepilogo .fo_tab_tool_total strong').each(function () {
            var raw = text($(this).text()).replace(/[^0-9.,\-]/g, '');
            if (raw.indexOf(',') !== -1) {
                raw = raw.replace(/\./g, '').replace(',', '.');
            }
            var amount = parseFloat(raw);
            if (!isFinite(amount)) {
                return;
            }

            var formatted = new Intl.NumberFormat('it-IT', {
                style: 'currency',
                currency: 'EUR'
            }).format(amount);

            if (text($(this).text()) !== formatted) {
                $(this).text(formatted);
            }
        });
    }

    function observeCartTotal() {
        var node = document.querySelector('#SIQO_Front_Content .fo_column_riepilogo .fo_tab_tool_total');
        if (!node || node.getAttribute('data-siqo-observed') === '1') {
            return;
        }

        node.setAttribute('data-siqo-observed', '1');
        new MutationObserver(normalizeCartTotal).observe(node, {
            childList: true,
            characterData: true,
            subtree: true
        });
    }

    function updateStoryState() {
        var $story = $('#SIQO_Front_Content .fo_column_story');
        if (!$story.length) {
            return;
        }

        /*
         * La colonna nascosta da `siqo-story-empty` nasconde anche i figli:
         * `offsetParent` vale null per tutti, il conteggio resta 0 e la classe
         * non viene mai tolta. La colonna spariva per sempre, con lo storico
         * dentro. Quando la colonna e' marcata vuota si misura quindi il
         * `display` del singolo elemento, che non dipende dall'antenato.
         */
        var columnHidden = $story.hasClass('siqo-story-empty');
        var visible = 0;

        $story.find('.fo_story').each(function () {
            var shown = columnHidden
                ? ( window.getComputedStyle(this).display !== 'none' )
                : ( this.offsetParent !== null );

            if (shown && text($(this).text()) !== '') {
                visible++;
            }
        });

        $story.toggleClass('siqo-story-empty', visible === 0);
    }

    function ensureFooterSummary() {
        if ($('.siqo-footer-summary').length) {
            return;
        }

        var $summary = $(
            '<div class="siqo-footer-summary" aria-live="polite">' +
                '<span class="siqo-footer-count">0 articoli</span>' +
                '<strong class="siqo-footer-total">€ 0,00</strong>' +
            '</div>'
        );
        var $primary = $('.FO_flash_tab_footer [fo_order_type="new_order"]').first();

        if ($primary.length) {
            $primary.before($summary);
        } else {
            $('.FO_flash_tab_footer').first().append($summary);
        }
    }

    function ensureSheetChrome() {
        var $col2 = $('#SIQO_Front_Content .fo_tab_col_2');
        var $col3 = $('#SIQO_Front_Content .fo_tab_col_3');

        if ($col2.length && !$col2.attr('data-siqo-sheet')) {
            $col2.attr('data-siqo-sheet', '1').prepend(
                '<div class="siqo-sheet-head"><strong>Varianti e quantità</strong><button type="button" class="siqo-sheet-close" data-siqo-close>Chiudi</button></div>'
            );
        }

        if ($col3.length && !$col3.attr('data-siqo-sheet')) {
            $col3.attr('data-siqo-sheet', '1').prepend(
                '<div class="siqo-sheet-head"><strong>Tastierino prezzo</strong><button type="button" class="siqo-sheet-close" data-siqo-close>Chiudi</button></div>'
            );
        }

        var $modal = $('.FO_flash_tab_order_container').first();
        if ($modal.length && !$modal.find('.siqo-sheet-backdrop').length) {
            $modal.append('<button type="button" class="siqo-sheet-backdrop" data-siqo-backdrop aria-label="Chiudi pannello"></button>');
        }
    }

    function syncSheets() {
        var show2 = text($('.fo_tab_col_2').attr('fo_show')) === 'show';
        var show3 = text($('.fo_tab_col_3').attr('fo_show')) === 'show';
        var open = isMobile() && (show2 || show3);

        $('body').toggleClass('siqo-sheet-open', open);
        $('.fo_variant_show_button').attr('aria-expanded', show2 ? 'true' : 'false');
        $('.fo_pay_show_keyboard_button').attr('aria-expanded', show3 ? 'true' : 'false');
    }

    function closeSheets() {
        var $cols = $('.fo_tab_col_2, .fo_tab_col_3');

        $cols.attr('fo_show', 'hide');

        if (isMobile()) {
            $cols.hide();
        } else {
            $cols.css('display', '');
        }

        $('body').removeClass('siqo-sheet-open');
        $('.fo_variant_show_button, .fo_pay_show_keyboard_button').attr('aria-expanded', 'false');
    }

    function storyStatusLabel(status) {
        var labels = {
            pending: 'In attesa',
            processing: 'In preparazione',
            completed: 'Completato',
            cancelled: 'Annullato',
            refunded: 'Rimborsato',
            failed: 'Fallito',
            'on-hold': 'In sospeso'
        };

        return labels[status] || status || 'Stato sconosciuto';
    }

    function formatStoryDate(value) {
        if (!value) {
            return '';
        }

        var date = new Date(String(value).replace(' ', 'T'));
        if (isNaN(date.getTime())) {
            return String(value);
        }

        function pad(number) {
            return number < 10 ? '0' + number : String(number);
        }

        return pad(date.getDate()) + '/' + pad(date.getMonth() + 1) + '/' + date.getFullYear() +
            ' ' + pad(date.getHours()) + ':' + pad(date.getMinutes());
    }

    function storyItemData($item) {
        var qty = number($item.find('[fo_tab_target="qty"]').first().val());
        var price = number($item.find('[fo_tab_target="price"]').first().val());
        var fallback = number($item.attr('foprodtot'));

        if (qty <= 0) {
            qty = 1;
        }
        if (price <= 0 && fallback > 0) {
            price = fallback;
        }

        return {
            name: text($item.find('.FO_prod_name_manage').first().text()) || 'Articolo',
            qty: qty,
            price: price,
            note: text($item.find('[fo_tab_target="note"]').first().val()),
            modification: text($item.find('[fo_tab_target="item_note"]').first().val()),
            image: text($item.find('.FO_prod_img img').first().attr('src'))
        };
    }

    function ensureStorySheet() {
        var $sheet = $('.siqo-story-sheet');

        if ($sheet.length) {
            return $sheet;
        }

        $sheet = $(
            '<div class="siqo-story-sheet" role="dialog" aria-modal="true" aria-labelledby="siqo-story-title">' +
                '<button type="button" class="siqo-story-backdrop" data-siqo-story-close aria-label="Chiudi dettaglio ordine"></button>' +
                '<section class="siqo-story-panel">' +
                    '<header class="siqo-story-head">' +
                        '<div>' +
                            '<span class="siqo-story-eyebrow">Storico tavolo</span>' +
                            '<h2 id="siqo-story-title">Ordine</h2>' +
                        '</div>' +
                        '<button type="button" class="siqo-story-close" data-siqo-story-close aria-label="Chiudi">Chiudi</button>' +
                    '</header>' +
                    '<p class="siqo-story-meta"></p>' +
                    '<ul class="siqo-story-items"></ul>' +
                    '<footer class="siqo-story-foot">' +
                        '<span>Totale ordine</span>' +
                        '<strong>€ 0,00</strong>' +
                    '</footer>' +
                '</section>' +
            '</div>'
        );

        var $host = $('.FO_flash_tab_order_container').first();
        if ($host.length) {
            $host.append($sheet);
        } else {
            $('body').append($sheet);
        }

        return $sheet;
    }

    function closeStorySheet() {
        var $sheet = $('.siqo-story-sheet');

        $sheet.removeClass('is-open').attr('aria-hidden', 'true');
        $('body').removeClass('siqo-story-open');

        if ($sheet.data('siqo-trigger')) {
            var trigger = $sheet.data('siqo-trigger');
            $sheet.removeData('siqo-trigger');
            if (trigger && document.contains(trigger)) {
                trigger.focus({ preventScroll: true });
            }
        }
    }

    function openStorySheet(trigger) {
        var $trigger = $(trigger);
        var orderId = text($trigger.attr('fo_order_id'));
        var tableId = text($trigger.attr('fotableid'));

        if (!orderId) {
            return;
        }

        var $sheet = ensureStorySheet();
        var $items = $sheet.find('.siqo-story-items').empty();
        var $panel = $sheet.find('.siqo-story-panel');
        var tableName = text($('.fo_table_cell[fo_tableid="' + tableId + '"]').first().attr('fotable')) || 'Tavolo';
        var status = text($trigger.attr('fo_order_status'));
        var createdAt = formatStoryDate(text($trigger.attr('fo_order_date_created')));
        var orderTotal = number($trigger.attr('fo_order_total'));
        var itemsTotal = 0;
        var count = 0;

        $('.fo_column_story .fo_tab_prod[fotableid="' + tableId + '"][fo_index_story="' + orderId + '"]').each(function () {
            var item = storyItemData($(this));
            var lineTotal = item.price * item.qty;
            var $li = $('<li class="siqo-story-item"></li>');
            var $body = $('<div class="siqo-story-item-body"></div>');
            var $copy = $('<div class="siqo-story-item-copy"></div>');
            var $price = $('<strong class="siqo-story-item-price"></strong>');

            itemsTotal += lineTotal;
            count += item.qty;

            $li.append($('<span class="siqo-story-item-qty"></span>').text(item.qty + '×'));
            if (item.image) {
                $body.append(
                    $('<span class="siqo-story-item-thumb"></span>').append(
                        $('<img alt="">').attr('src', item.image).attr('alt', item.name)
                    )
                );
            }
            $copy.append($('<span class="siqo-story-item-name"></span>').text(item.name));
            if (item.note) {
                $copy.append($('<span class="siqo-story-item-note"></span>').text(item.note));
            }
            if (item.modification) {
                $copy.append($('<span class="siqo-story-item-note siqo-story-item-modification"></span>').text('Modifiche: ' + item.modification));
            }
            $body.append($copy);
            $li.append($body);
            $li.append($price.text(currency.format(lineTotal)));
            $items.append($li);
        });

        if (!count) {
            $items.append('<li class="siqo-story-empty">Nessun dettaglio articoli disponibile per questo ordine.</li>');
        }

        var total = orderTotal > 0 ? orderTotal : itemsTotal;
        var meta = [tableName, storyStatusLabel(status), createdAt, count ? (count === 1 ? '1 articolo' : count + ' articoli') : ''];
        meta = meta.filter(function (value) {
            return value !== '';
        });

        $sheet.find('#siqo-story-title').text('Ordine #' + orderId);
        $sheet.find('.siqo-story-meta').text(meta.join(' · '));
        $sheet.find('.siqo-story-foot strong').text(currency.format(total));
        $sheet.data('siqo-trigger', trigger).attr('aria-hidden', 'false').addClass('is-open');
        $('body').addClass('siqo-story-open');

        window.setTimeout(function () {
            $panel.find('[data-siqo-story-close]').last().trigger('focus');
        }, 30);
    }

    function initSheets() {
        $('#SIQO_Front_Content .fo_tab_col_2, #SIQO_Front_Content .fo_tab_col_3').each(function () {
            if (!$(this).attr('fo_show')) {
                $(this).attr('fo_show', 'hide');
            }
        });

        ensureSheetChrome();
        syncSheets();
    }

    function makeAccessible() {
        /*
         * Solo gli elementi non ancora etichettati: dopo il primo giro i
         * selettori non trovano nulla e la funzione costa quasi zero. Così
         * possiamo richiamarla a ogni refresh senza ripercorrere 90+ card,
         * e i pulsanti aggiunti via AJAX ricevono comunque le loro etichette.
         */
        $('#SIQO_Front_Content .fo_table_cell:not([role])').each(function () {
            var $card = $(this);
            $card.attr({ role: 'button', tabindex: '0' });
        });

        $('#SIQO_Front_Content .fo_tab_prod:not([role])').each(function () {
            var $tile = $(this);
            $tile.find('img, svg').attr('draggable', 'false');
            var label = text($tile.find('.FO_prod_name_manage').first().text()) || 'Prodotto';
            $tile.attr({
                role: 'button',
                tabindex: '0',
                'aria-label': label
            });
        });

        $('#SIQO_Front_Content .fo_tab_prod_remove:not([aria-label])').each(function () {
            var $remove = $(this);
            var label = text($remove.closest('.fo_tab_prod').find('.FO_prod_name_manage').first().text()) || 'prodotto';
            $remove.attr({
                role: 'button',
                tabindex: '0',
                'aria-label': 'Rimuovi ' + label
            });
        });

        $('#SIQO_Front_Content .fo_cat_butt:not([role])').each(function () {
            var $button = $(this);
            var label = text($button.text()) || 'Categoria';
            $button.attr({
                role: 'button',
                tabindex: '0',
                'aria-label': label
            });
        });

        $('#SIQO_Front_Content .fo_order_table_story[fo_order_id]:not([aria-label])').each(function () {
            var $button = $(this);
            var orderId = text($button.attr('fo_order_id'));
            if (!orderId) {
                return;
            }

            $button.attr({
                role: 'button',
                tabindex: '0',
                'aria-label': 'Apri dettaglio ordine ' + orderId
            });
        });

        if (!$('#SIQO_Front_Content .fo_cat_butt.siqo-active').length) {
            $('#SIQO_Front_Content .fo_cat_butt').first().addClass('siqo-active');
        }
    }

    function setActiveCategory(target) {
        var $button = $(target).closest('.fo_cat_butt');
        if (!$button.length) {
            return;
        }

        $('#SIQO_Front_Content .fo_cat_butt').removeClass('siqo-active');
        $button.addClass('siqo-active');
    }

    function updateChromeOffset() {
        var header = document.querySelector('.siqo-app-header');
        var offset = header ? Math.round(header.getBoundingClientRect().height) : 0;

        document.documentElement.style.setProperty('--siqo-app-header-offset', offset + 'px');

        /*
         * Altezza REALE del footer del pannello ordine.
         *
         * Su mobile i pannelli varianti/tastierino sono fogli fissi che scorrono:
         * il padding-bottom era fisso a 72px, ma il footer su un telefono arriva
         * a ~123px (si avvolge su due righe). Il risultato era che l'ultimo
         * pezzo del pannello (la textarea "Modifiche", i tasti in basso) restava
         * coperto dalla barra. Qui la misura si legge dal DOM e il CSS la usa.
         *
         * Se il pannello è chiuso il footer misura 0: in quel caso NON si
         * scrive il valore, altrimenti il padding dei fogli collasserebbe a
         * 12px e il problema tornerebbe appena aperto il tavolo. Il valore si
         * aggiorna alla prima apertura, quando il footer ha una misura vera.
         */
        var footer = document.querySelector('.FO_flash_tab_footer');
        var footerH = footer ? Math.round(footer.getBoundingClientRect().height) : 0;

        if (footerH > 0) {
            document.documentElement.style.setProperty('--siqo-order-footer-h', (footerH + 12) + 'px');
        }
    }

    function refresh() {
        defaultStatuses();
        updateChromeOffset();
        updateSummary();
        ensureFooterSummary();

        /*
         * Etichette e accessibilità riguardano elementi statici: si fanno una
         * volta sola. Prima ogni refresh ripercorreva tutti i prodotti
         * (90+) per riassegnare gli stessi attributi, e sul telefono si
         * sentiva a ogni apertura/aggiornamento del pannello.
         */
        if (!labelsDone) {
            normalizeQtyLabel();
            normalizeMetaLabels();
            labelsDone = true;
        }

        makeAccessible();

        normalizeCartTotal();
        observeCartTotal();
        updateCartRows();
        updatePayButtonState();
        updateVariantState();
        updateStoryState();
    }

    function scheduleRefresh() {
        window.clearTimeout(refreshTimer);
        refreshTimer = window.setTimeout(refresh, 80);
    }

    /*
     * Refresh leggero per quando cambia SOLO il carrello.
     *
     * `refresh()` completo costa ~15 selettori globali su 130+ card: chiamarlo
     * a ogni prodotto aggiunto era la causa del ritardo percepito al click.
     * Qui si rifanno soltanto le parti che dipendono dalle righe del carrello.
     */
    function scheduleCartRefresh() {
        window.clearTimeout(cartRefreshTimer);
        cartRefreshTimer = window.setTimeout(function () {
            updateSummary();
            updateCartRows();
            updatePayButtonState();
            updateVariantState();
            normalizeCartTotal();
        }, 30);
    }

    function wrapGlobal(name, before, after) {
        var original = window[name];

        window[name] = function () {
            if (typeof before === 'function') {
                before.apply(this, arguments);
            }

            var result;
            if (typeof original === 'function') {
                result = original.apply(this, arguments);
            }

            if (typeof after === 'function') {
                after.apply(this, arguments);
            }

            return result;
        };
    }

    $(function () {
        installLegacyAliases();
        document.documentElement.classList.add('siqo-operator-mode');
        $('body').addClass('siqo-operator-mode');

        defaultStatuses();
        ensureFooterSummary();
        initSheets();
        refresh();
        wasMobile = isMobile();

        wrapGlobal('SIQO_tab_Card_show', function () {
            closeStorySheet();
            $('body').addClass('siqo-table-open');
            closeSheets();
        }, function () {
            window.setTimeout(refresh, 80);
        });

        wrapGlobal('SIQO_tab_Card_hide', null, function () {
            closeStorySheet();
            $('body').removeClass('siqo-table-open');
            closeSheets();
            window.setTimeout(refresh, 50);
        });

        wrapGlobal('SIQO_tab_go_order', null, function () {
            closeStorySheet();
            $('body').removeClass('siqo-table-open');
            closeSheets();
        });

        wrapGlobal('SIQO_tab_show_keyboard_button', null, function () {
            window.setTimeout(syncSheets, 0);
        });

        wrapGlobal('SIQO_tab_show_variation_button', null, function () {
            window.setTimeout(syncSheets, 0);
        });

        wrapGlobal('siqo_tab_parse_item_note', null, function () {
            window.setTimeout(refresh, 0);
        });

        /*
         * Ogni modifica deve comparire SUBITO nel riepilogo.
         *
         * Prima solo "Modifiche" innescava un refresh: aggiungendo note,
         * temperatura, opzioni rapide, prezzo, quantità o una variante il
         * carrello restava fermo e il dettaglio appariva solo al prodotto
         * successivo (era quello a far ripartire updateCartRows).
         *
         * Prezzo e quantità sono i più visibili: la riga mostra
         * "2× · €5,00" tramite data-qty-label/data-price-label, che vengono
         * scritti solo da updateCartRows(). Senza questo refresh il prezzo
         * modificato restava vecchio anche nel conto del "Paga tavolo".
         */
        ['siqo_tab_parse_note', 'siqo_tab_parse_temp', 'siqo_tab_parse_option', 'siqo_tab_parse_variant', 'siqo_tab_parse_price', 'siqo_tab_parse_qty'].forEach(function (fn) {
            wrapGlobal(fn, null, function () {
                scheduleCartRefresh();
            });
        });

        document.addEventListener('click', function (event) {
            if (event.target.closest('.siqo-pay-disabled')) {
                event.preventDefault();
                event.stopImmediatePropagation();
                showCartHint();
                return;
            }

            var close = event.target.closest('[data-siqo-close]');
            if (close) {
                event.preventDefault();
                event.stopPropagation();
                closeSheets();
                return;
            }

            var backdrop = event.target.closest('[data-siqo-backdrop]');
            if (backdrop) {
                event.preventDefault();
                closeSheets();
                return;
            }

            if (event.target.closest('[data-siqo-story-close]')) {
                event.preventDefault();
                event.stopPropagation();
                closeStorySheet();
                return;
            }

            var storyTrigger = event.target.closest('.fo_order_table_story[fo_order_id]');
            if (storyTrigger) {
                openStorySheet(storyTrigger);
            }

            if (event.target.closest('.fo_cat_butt')) {
                setActiveCategory(event.target);
            }
        }, true);

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' && event.key !== ' ') {
                return;
            }

            var target = event.target.closest('.fo_table_cell, .fo_tab_prod, .fo_cat_butt, .fo_order_table_story');
            if (!target) {
                return;
            }

            event.preventDefault();
            target.click();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }

            if ($('.siqo-story-sheet.is-open').length) {
                event.preventDefault();
                closeStorySheet();
                return;
            }

            if ($('body').hasClass('siqo-sheet-open')) {
                closeSheets();
            }
        });

        $(document).on('ajaxComplete', scheduleRefresh);

        if (window.MutationObserver) {
            /*
             * Due observer separati, per non pagare il refresh completo a ogni
             * prodotto aggiunto (era il ritardo di ~1s al click):
             *
             * - `stateObserver` guarda solo gli attributi di stato (tavolo
             *   aperto/chiuso, foglio mostrato) e fa il refresh completo;
             * - `cartObserver` guarda l'arrivo/rimozione di righe nel carrello
             *   e fa il refresh leggero.
             */
            var stateObserver = new MutationObserver(function (mutations) {
                var meaningful = mutations.some(function (mutation) {
                    return mutation.type === 'attributes' &&
                        (mutation.attributeName === 'fotable_status' || mutation.attributeName === 'fo_show');
                });
                if (meaningful) {
                    scheduleRefresh();
                }
            });

            var target = document.getElementById('SIQO_Front_Content');
            if (target) {
                stateObserver.observe(target, {
                    attributes: true,
                    attributeFilter: ['fotable_status', 'fo_show'],
                    subtree: true
                });
            }

            var cart = document.querySelector('#SIQO_Front_Content .fo_column_riepilogo');
            if (cart) {
                var cartObserver = new MutationObserver(function () {
                    scheduleCartRefresh();
                });
                cartObserver.observe(cart, { childList: true });
            }
        }

        $(window).on('resize orientationchange', function () {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(function () {
                var mobile = isMobile();

                if (mobile !== wasMobile) {
                    closeSheets();
                    wasMobile = mobile;
                }

                syncSheets();
                refresh();
            }, 120);
        });
    });
})(jQuery);
