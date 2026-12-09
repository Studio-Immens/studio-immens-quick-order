function SIQO_show_pages_rapid_impost( pageId ){
	jQuery('[fo_page_id="'+pageId+'"]').slideDown();
}

function SIQO_hide_pages_rapid_impost( pageId ){
	jQuery('[fo_page_id="'+pageId+'"]').slideUp();
}

function SIQO_toggle_pages_rapid_impost( pageId ){
	jQuery('[fo_page_id="'+pageId+'"]').slideToggle();
}

jQuery(document).ready(function($) {
	   "use strict";


    //jQuery('.fo_column_products .fo_tab_prod').bind('touchstart', function(event) {
	//	console.log(event);
	//	jQuery(event).trigger('ondragstart');
	//	//element.ontouchstart
	//});


});


function SIQO_Hide_all_popup(targetClass){
	jQuery(targetClass).each(function(i,e){
		jQuery(e).hide();
	});
}

/*
	var coll = document.getElementsByClassName("collapsible");
	var i;

	for (i = 0; i < coll.length; i++) {
	  coll[i].addEventListener("click", function() {
	    this.classList.toggle("active");
	    var content = this.nextElementSibling;
	    if (content.style.display === "block") {
	      content.style.display = "none";
	    } else {
	      content.style.display = "block";
	    }
	  });
	}
*/

function SIQO_toggle_elements( target ) {
	console.log(target);
	jQuery(target).toggle();
}

function SIQO_Remove_Item_to_Order( target ) {
	jQuery(target).parent().parent().remove();
	jQuery('#FOProdNumber').text( parseInt(jQuery('#FOProdNumber').text()) - 1 );
	jQuery('#FOProdNumberMenu').text( parseInt(jQuery('#FOProdNumberMenu').text()) - 1 );
}

function SIQO_Add_Item_to_Order( target ) {
	var id, category, name, permalink, image, quantity, note, value;
	id = jQuery(target).parent().parent().attr('foid');
	category = jQuery(target).parent().parent().attr('focategories');
	name = jQuery(target).parent().parent().attr('foname');

	permalink = jQuery(target).parent().parent().find('.fopermalink a').attr('href');
	image = jQuery(target).parent().parent().find('.fopermalink a').html();

	quantity = jQuery(target).parent().parent().find('.foquantity').text();
	note = jQuery(target).parent().parent().find('.fonote textarea').val();
	value = jQuery(target).parent().find('input').val();


//console.log(image);
	var copy = jQuery(target).parent().parent().clone();
	copy.find('.FOAddBut').attr('onclick', 'SIQO_Remove_Item_to_Order(this);return false;');
	copy.find('.FOAddBut').text('RIMUOVI');

	// copy.find('.prod_input input').attr('name', jQuery('#FOProdNumber').text()+'~'+id+'~' );

	jQuery('#FOProdNumber').text( parseInt(jQuery('#FOProdNumber').text()) + 1 );
	jQuery('#FOProdNumberMenu').text( parseInt(jQuery('#FOProdNumberMenu').text()) + 1 );

	jQuery('#FOProdNumberMenu').parent().css( "background-color", 'var(--fo-invert-color)');
	jQuery('#FOProdNumberMenu').parent().css( "opacity", '1');

	setTimeout( function(){ 
		jQuery('#FOProdNumberMenu').parent().css( "background-color", 'var(--fo-bg3-color)'); 
		jQuery('#FOProdNumberMenu').parent().css( "opacity", '0.5');
	},800);

	copy.attr('foindex', jQuery('#FOProdNumber').text());

jQuery('#summ_order').append( copy );
	
	// jQuery(target).parent().parent().addClass('selected');

}


function SIQO_validate_order_form( target ){
	if ( jQuery(target).parent().find('#table_name').val() <= 0 ) {
		event.preventDefault();
		alert('seleziona il numero del tavolo');
		return false;
	} else{
		jQuery('#left-fixed-menu').animate({left:'-100%'});
		jQuery('.FOloadingMessage').show();
		SIQO_assign_index_to_inputs(this);
	}
}


function SIQO_assign_index_to_inputs(){
	// event.preventDefault();
	var table = jQuery('#summ_order').find('tr');

	table.each(function(I,E){
		var foindex = jQuery(E).attr('foindex');
		var stringToAdd = 'foindex['+foindex+']';
// console.log(jQuery(E).find('input, textarea'));
		jQuery(E).find('input, textarea').each(function(i,e){
			var name = jQuery(e).attr('name');
			// if ( name.indexOf('[') ) {
// 				var newName = stringToAdd+name.slice(0, name.indexOf('['))+']'+name.slice(name.indexOf('['));
			// } else{
// 				var newName = stringToAdd+name+']';
			// }
			var newName = stringToAdd+name;
			jQuery(e).attr('name', newName );
			console.log(newName);
		});
	});
}

// let FOstickyParent = document.querySelector('.sticky').parentElement;
// while (FOstickyParent) {
//   const hasOverflow = getComputedStyle(FOstickyParent).overflow;
//   if (hasOverflow !== 'visible') {
//     console.log(hasOverflow, parent);
//   }
//   let FOstickyParent = FOstickyParent.parentElement;
// }

function SIQO_Edit_Item_ingredients(trigger){
	// $(trigger).next().;
}

function FOSearchIngred(search) {
	var searchValue = jQuery(search).val();
	var FilterSec = jQuery(search).next();

	FilterSec.find('.SIQOIngredProdTab').each(function(index, element){
		var DataInput = jQuery(element).find('input');
		if (DataInput.length > 0) {
			var regExp = new RegExp(searchValue, "i");
	        if (regExp.test(jQuery(DataInput).val())) {
	            // jQuery(element).slideUp();
	            jQuery(element).slideDown();
	        } else {
	        	// jQuery(element).slideDown();
	        	jQuery(element).slideUp();
	        }
		}
		if ( searchValue == '') {jQuery(element).slideUp();}
	});

	// console.log(searchValue);
	// console.log('--------');
	// console.log(FilterSec);
}

function FOadvToRegularFit(input){
	var editIng = jQuery(input).closest('.foProdCard').find('input[value='+jQuery(input).val()+']');
	if ( !jQuery(input).is(':checked') ) {
		editIng.each(function(i,e){
			jQuery(e).addClass('SIQOstatus_modified');
			jQuery(e).attr('checked','');
		});
		// jQuery(input).closest('.foProdCard').find('#FOeditIngTab input[value='+jQuery(input).val()+']').addClass('SIQOstatus_modified');
	} else{
		editIng.each(function(i,e){
			jQuery(e).removeClass('SIQOstatus_modified');
			jQuery(e).attr('checked','checked');
		});
		// jQuery(input).closest('.foProdCard').find('#FOeditIngTab input[value='+jQuery(input).val()+']').removeClass('SIQOstatus_modified');
	}
}

function FOaddIng(input){
	jQuery(input).attr('onclick', 'FOremoveIng(this);FOcheckCardModified(this);');
		var copy = jQuery(input).parent().clone();
	copy.addClass('SIQOstatus_modified');
	// console.log( jQuery(input).parent().parent().parent() );
	jQuery(input).parent().parent().parent().prepend(copy);
	// if ( jQuery(input).parent().parent().parent().find('[modified=modified]').length ) {
	// 	jQuery(input).parent().parent().parent().parent().addClass('SIQOstatus_modified');
	// }
	FOcheckIfModified(input);
	jQuery(input).parent().remove();
}

function FOcheckIfModified(input){
	if ( !jQuery(input).is(':checked') ) {
		jQuery(input).parent().addClass('SIQOstatus_modified');
	} else{
		jQuery(input).parent().removeClass('SIQOstatus_modified');
	}
	FOcheckCardModified(input);
}
function FOcheckCardModified(input){
	// if ( jQuery(input).closest('.foProdCard').find('.SIQOstatus_modified').length ) {
	// 	jQuery(input).closest('.foProdCard').addClass('SIQOstatus_modified');
	// } else{
	// 	jQuery(input).closest('.foProdCard').removeClass('SIQOstatus_modified');
	// }
	jQuery('.foProdCard').each(function(i,e){
		if ( jQuery(e).find('.SIQOstatus_modified').length ) {
			jQuery(e).addClass('SIQOstatus_modified');
		} else{
			jQuery(e).removeClass('SIQOstatus_modified');
		}
	})
}
function FOremoveIng(input){
	// var parent = jQuery(input).parent();
	jQuery(input).parent().removeClass('SIQOstatus_modified');

	jQuery(input).attr('onclick', 'FOaddIng(this);FOcheckCardModified(this);');
		var copy = jQuery(input).parent().clone();
	copy.removeClass('SIQOstatus_modified');
	jQuery(input).parent().parent().find('.FOIngredProdSec').prepend(copy);

	if ( jQuery(input).parent().parent().find('input[modified=modified]:checked').length  <= 0 &&
	 jQuery(input).parent().parent().find('input[modified=native]:checked').length < jQuery(input).attr('nat-ing') ) {
		jQuery(input).parent().parent().parent().removeClass('SIQOstatus_modified');
	}
	FOcheckIfModified(input);
	jQuery(input).parent().remove();
}
function FOcheckIng(input){
	if ( !jQuery(input).is(':checked') ) {
		jQuery(input).parent().addClass('SIQOstatus_modified');
	} else{
		jQuery(input).parent().removeClass('SIQOstatus_modified');
	}
	if ( jQuery(input).parent().parent().find('input[modified=native]:checked').length < jQuery(input).attr('nat-ing') ) {
		jQuery(input).parent().parent().parent().parent().addClass('SIQOstatus_modified');
	} else {
		jQuery(input).parent().parent().parent().parent().removeClass('SIQOstatus_modified');
	}
}

function toggleFullScreen() {
  if (!document.fullscreenElement) {
    document.documentElement.requestFullscreen();
  } else if (document.exitFullscreen) {
    document.exitFullscreen();
  }
}

function SIQO_grid_adjust( value ){
	console.log(value);
	document.documentElement.style.setProperty('--fo-grid-width', value+'%');
	jQuery('.GridRange').val(value);
}




function SIQO_animate_css( target, first, second, time = 200 ) {
	if ( second == null || second == '' ) { second = first}
var target = target;
var first = first;
var second = second;
var time = time;

    jQuery(target).animate({ first }, time, function(){
        jQuery(target).animate({ second }, time, function(){
            SIQO_animate_css( target, first, second, time );
        });
    });
}






function FOallowDrop(ev) {
  ev.preventDefault();
}

function FOdrag(ev) {
	//jQuery(input)
	var foprodid = ev.target.attributes.foprodid.nodeValue;
	//var foprodid = jQuery(input).attr('foprodid');

	//console.log(ev);
	// console.log(jQuery(ev.target).find('.FO_prod_name_manage').text());
	// console.log(foprodid);
	ev.dataTransfer.setData("foprodid", foprodid);
	ev.dataTransfer.setData("foprodname", jQuery(ev.target).find('.FO_prod_name_manage').text().trim());
}

function FOdrop(ev) {
	ev.preventDefault();
	var foprodid = ev.dataTransfer.getData("foprodid");
	var foprodname = ev.dataTransfer.getData("foprodname");
	var fo_cat_name = ev.target.attributes.fo_cat_name.nodeValue;
	var fo_cat_id = ev.target.attributes.fo_cat_id.nodeValue;
	var fo_cat_ceck = ev.target.attributes.fo_cat_ceck.nodeValue;

	console.log(foprodid);
	console.log(foprodname);

	console.log(fo_cat_name);
	console.log(fo_cat_id);
	console.log(fo_cat_ceck);

	var args = [];

	args['foprodid'] = foprodid;
	args['foprodname'] = foprodname;
	args['fo_cat_name'] = fo_cat_name;
	args['fo_cat_id'] = fo_cat_id;
	args['fo_cat_ceck'] = fo_cat_ceck;
	args['fo_cat_copy'] = jQuery('.fo_cat_copy').attr('fo_cat_copy');
	
	jQuery('.fo_tab_prod[foprodid="'+foprodid+'"]').attr('fomacrocat',fo_cat_name);
console.log(fo_cat_name);
	if (args['fo_cat_copy']) {

	} else{
		jQuery('.fo_tab_prod[foprodid="'+foprodid+'"]').hide();
	}

	SIQOP_change_category( args );
	// ev.target.appendChild(document.getElementById(data));

}

function touchstartDrag(event,input) {
	if (jQuery('input[name="siqop_touch_drag_drop"]').prop('checked')) {
	
	  var prod = jQuery(input);
	
	  let left = parseFloat(event.touches[0].clientX) - 50;
	  let top = parseFloat(event.touches[0].clientY) - 25;
	
	  prod.addClass("fo_touch_drag");
	  prod.css("left", left+"px");
	  prod.css("top", top+"px");
	  prod.attr("fo_posX", left+50);
	  prod.attr("fo_posY", top+25);
	}
}

function FOtouchdrop(event) {
	if (jQuery('input[name="siqop_touch_drag_drop"]').prop('checked')) {
		var elem = jQuery(event.target).closest('.fo_tab_prod');
			jQuery(elem).removeClass("fo_touch_drag");
			jQuery(elem).css("left", "");
			jQuery(elem).css("top", "");

		var targ = document.elementFromPoint(jQuery(elem).attr('fo_posX'),jQuery(elem).attr('fo_posY')) // x, y

		if (jQuery(targ).hasClass('fo_cat_butt')) {

			var foprodid = jQuery(elem).attr("foprodid");
			var foprodname = jQuery(elem).find('.FO_prod_name_manage').text().trim();
			var fo_cat_name = jQuery(targ).attr("fo_cat_name");
			var fo_cat_id = jQuery(targ).attr("fo_cat_id");
			var fo_cat_ceck = jQuery(targ).attr("fo_cat_ceck");
		
			var args = [];
		
			args['foprodid'] = foprodid;
			args['foprodname'] = foprodname;
			args['fo_cat_name'] = fo_cat_name;
			args['fo_cat_id'] = fo_cat_id;
			args['fo_cat_ceck'] = fo_cat_ceck;
			args['fo_cat_copy'] = jQuery('.fo_cat_copy').attr('fo_cat_copy');
			
			SIQOP_change_category( args );

			jQuery(elem).attr('fomacrocat',fo_cat_name);
			jQuery(elem).hide();

			console.log(elem);
		} else{
			
		}
	}
}









function SIQO_add_prod_to_favorites(input){
	if (jQuery('.SIQO_favourites_container').find('.foProdCard[foname="'+jQuery(input).attr('foname')+'"]').length > 0 ) {
		SIQO_alert('',jQuery('#FO_favourite_alert').text());
		return;
	}

	var p_clone = jQuery(input).clone();

	p_clone.attr('focategories','SIQO_favourite');

	p_clone.find('.foheart span').removeClass('dashicons-heart');
	p_clone.find('.foheart span').addClass('dashicons-no');
	
	p_clone.find('.foheart').attr('onclick',"SIQO_remove_prod_from_favorites(jQuery(this).closest('.foProdCard'))");

	jQuery('.SIQO_favourites_container').prepend(p_clone);


}

function SIQO_remove_prod_from_favorites(input){
	jQuery(input).remove();
}









function SIQO_refine_search(input, def = 'show'){
	var searchVal = jQuery(input).val();
	var target = jQuery(input).attr('fotargetcat');
	var items = jQuery('#products_container [focategories='+target+']');

		items.each(function(index, row){
		var allDataPerRow = jQuery(row).find('.foname');
		if (allDataPerRow.length > 0) {
			var found = false;
			allDataPerRow.each(function(ind, td) {
				var regExp = new RegExp(searchVal, "i");
				if (regExp.test(jQuery(td).text())) {
					found = true;
					return false;
				}
			});
			if (def == 'hide' && searchVal == '') {
				jQuery(items).fadeOut();
			}
			if(found === true) {
				jQuery(row).css('scale','1');
				jQuery(row).show();
			}else {
				if (searchVal == '') {
					jQuery(row).css('scale','1');
					jQuery(row).show();
				} else {
					jQuery(row).css('scale','0');
					jQuery(row).fadeOut();
				}
			}
		}
	});
}
function siqo_selected_allergens() {
	var selected = [];
	jQuery('[data-siqo-allergen].is-active').each(function () {
		selected.push(String(jQuery(this).attr('data-siqo-allergen')));
	});
	return selected;
}

function siqo_row_has_selected_allergen(row) {
	var selected = siqo_selected_allergens();
	if (!selected.length) {
		return false;
	}
	var raw = String(jQuery(row).attr('data-siqo-allergens') || '');
	if (!raw) {
		return false;
	}
	var ids = raw.split(',');
	for (var i = 0; i < ids.length; i++) {
		if (selected.indexOf(String(ids[i]).trim()) > -1) {
			return true;
		}
	}
	return false;
}

function SIQO_search_for_all(input){
	var searchVal = jQuery(input).val();
	var sections = jQuery('#products_container .siqo-menu-section[data-category]');
	var items = sections.find('.foProdCard');

	sections.not('.siqo-favourites-section').show();

	items.each(function(index, row){
		var allDataPerRow = jQuery(row).find('.foname');
		if (allDataPerRow.length > 0) {
			var found = false;
			var searchText = String( jQuery(row).attr('data-siqo-search') || allDataPerRow.text() || '' );
			var regExp = new RegExp(searchVal, "i");
			if (regExp.test(searchText)) {
				found = true;
			}
			if(found === true && !siqo_row_has_selected_allergen(row)) {
				jQuery(row).show();
			}else {
				jQuery(row).hide();
			}
		}
	});

	var visibleTotal = 0;
	sections.each(function(){
		var section = jQuery(this);
		if (section.hasClass('siqo-favourites-section')) {
			return;
		}
		var hasMatch = section.find('.foProdCard').filter(function(){
			return this.style.display !== 'none';
		}).length > 0;
		section.toggle(hasMatch);
		if (hasMatch) {
			visibleTotal++;
		}
	});
	jQuery('#siqo-search-empty').prop('hidden', visibleTotal > 0);
	jQuery('.siqo-toolbar-note').toggle(searchVal === '' && siqo_selected_allergens().length === 0);
}

jQuery(document).on('click', '[data-siqo-allergen]', function () {
	var $chip = jQuery(this);
	$chip.toggleClass('is-active').attr('aria-pressed', $chip.hasClass('is-active') ? 'true' : 'false');
	var hasFilter = siqo_selected_allergens().length > 0;
	jQuery('[data-siqo-allergen-clear]').prop('hidden', !hasFilter);
	SIQO_search_for_all(document.getElementById('siqo-menu-search'));
});

jQuery(document).on('click', '[data-siqo-allergen-clear]', function () {
	jQuery('[data-siqo-allergen]').removeClass('is-active').attr('aria-pressed', 'false');
	jQuery(this).prop('hidden', true);
	SIQO_search_for_all(document.getElementById('siqo-menu-search'));
});
function SIQO_search_for_target(input,target){
	var searchVal = jQuery(input).val();
	var items = jQuery(target);

	items.each(function(index, row){
		var allDataPerRow = jQuery(row).find('.foname');
		if (allDataPerRow.length > 0) {
			var found = false;
			allDataPerRow.each(function(ind, td) {
				var regExp = new RegExp(searchVal, "i");
				if (regExp.test(jQuery(td).text())) {
					found = true;
					return false;
				}
			});
			if(found === true) {
				jQuery(row).show();
				jQuery('.SIQO_order_list').show()
			}else {
				jQuery(row).hide();
			}
			if (searchVal == '') {jQuery(row).show();jQuery('.SIQO_order_list').show()}
		}
	});
}

function SIQO_inizialize_timer( check = '' ){
	console.log('--SIQO_inizialize_timer--');
	if ( check == 'table ') {
		jQuery('#result-container tr[identify="orders"] tr').each(function(i,e){
			if ( jQuery(e).attr('orderdata') != null ) {
				var status = jQuery(e).attr('orderstatus');
				if ( status != 'cancelled' && status != 'refunded' && status != 'completed' ) {
					SIQO_timer( jQuery(e) );
				} else{
					SIQO_clearTimer( jQuery(e) );
				}
			}
		});
	}else{
		jQuery('#result-container tr').each(function(i,e){
			if ( jQuery(e).attr('orderdata') != null ) {
				var status = jQuery(e).attr('orderstatus');
				if ( status != 'cancelled' && status != 'refunded' && status != 'completed' ) {
					SIQO_timer( jQuery(e) );
				} else{
					SIQO_clearTimer( jQuery(e) );
				}
			}
		});
	}
}


















  // date.getMonth();
  // date.getDate();
  // date.getFullYear();
//   date.getHours();
//   date.getMinutes();
//   date.getSeconds();
function SIQO_timer( target ){
	// SIQO_clearTimer( target );
	var status = jQuery(target).attr('orderstatus');
	var data = jQuery(target).attr('orderdata');
var adv_durat = parseInt(jQuery('#fotimer_duration').text());
	if ( jQuery('#fotimer_advanced').text() == 'yes' ) {
		// adv_durat = parseInt(jQuery('#fotimer_advanced_factor').text()) * parseInt(jQuery('#fotimer_duration').text()) * jQuery(target).find('[identify="products"]').length;
	}
	// console.log(jQuery(target).find('[identify="products"]').length);
	// console.log(adv_durat);

	var now = new Date();
	var date = new Date( data );

	var duration = parseInt( adv_durat ) * 60 * 1000;
	var difference = now.getTime() - date.getTime();
// difference = Math.floor(difference / 1000);
	var diff_min = duration - difference;
	diff_min = Math.floor(diff_min / 1000);
// console.log(diff_min);
	if ( status != 'cancelled' || status != 'refunded' || status != 'completed'  ) {
		SIQO_startTimer( diff_min, jQuery(target).find('.fotimer'), jQuery(target).attr('orderid') );
	} else{
		jQuery(target).find('.fotimer').slideUp();
		SIQO_clearTimer( jQuery(target) );
		clearInterval(jQuery(target).attr('orderid'));
	}
}

function SIQO_startTimer( duration, display, id ) {

	var status = jQuery(display).parent().parent().attr('orderstatus');
	if (status == 'cancelled' || status == 'refunded' || status == 'completed') {
		jQuery( display ).slideUp();
		SIQO_clearTimer( jQuery(display).parent().parent() );
		return;
	}
	// window.fointerval = [];
    	var start = Date.now();
    	var durat_fixed = parseInt( jQuery('#fotimer_duration').text() );
    	var percent = parseInt(durat_fixed*60) / 100;

	function timer( id ) {
		var diff = duration - ((Date.now() - start) / 1000);
		var minutes = (diff / 60) | 0;
		var seconds = (diff % 60) | 0;
		var fullseconds = diff | 0;
// console.log(fullseconds);	
		minutes_ = minutes < 10 ? "0" + minutes : minutes;
		seconds_ = seconds < 10 ? "0" + seconds : seconds;
		var time = minutes_ + ":" + seconds_;

jQuery( display ).removeClass('foyelcol');
jQuery( display ).removeClass('foerrcol');
jQuery( display ).removeClass('fo_status_timer_2');
jQuery( display ).removeClass('fo_status_timer_3');
// jQuery( display ).removeClass('foTimeOutAnim');
		jQuery( display ).text( time );
		jQuery( display ).css('width', parseInt(fullseconds) / percent +'%' );
		jQuery( display ).slideDown();

	if ( status == 'cancelled' || status == 'refunded' || status == 'completed' ) {
		jQuery(jQuery(display).parent().parent()).slideUp();
		SIQO_clearTimer(jQuery(display).parent().parent());
		clearInterval(id);
		return;
	} else{
		if (fullseconds <= 0  ) {
			clearInterval(id);
			SIQO_clearTimer(jQuery(display).parent().parent());
			return;
		} else{
				jQuery( display ).text( time );
				jQuery( display ).css('width', parseInt(fullseconds) / percent +'%' );
				jQuery(display).removeClass('foTimeOutAnim');
			if ( minutes < 10 &&  minutes > 5 ) {
				jQuery( display ).addClass('fo_status_timer_2');
				jQuery( display ).addClass('foyelcol');
			} else {
				if(minutes < 5) {
					jQuery( display ).removeClass('fo_status_timer_2');
					jQuery( display ).addClass('fo_status_timer_3');
					jQuery( display ).removeClass('foyelcol');
					jQuery( display ).addClass('foerrcol');
				}
			}
		}
	}
};
	// fointerval[String(id)] = setInterval(timer, 1000);
	setIntervalWrapper(timer, 1000, id);

	// window.fointerval.push( fointerval );
}

function SIQO_clearTimer( target ){
	console.log('SIQO_clearTimer');
	var id = jQuery(target).attr('orderid');
	var display = jQuery(target).find('.fotimer');
// var fointerval;
	// SIQO_startTimer( 0, display, id ).cancTimer(id);
	clearInterval( id );
	jQuery(display).text("00:00");
	jQuery(display).addClass('foTimeOutAnim');
	// return;
}

function setIntervalWrapper(callback, time) {
    var args = Array.prototype.slice.call(arguments, 1);
    args[0] = setInterval(function() {
        callback.apply(null, args);
    }, time);
}


// function SIQO_loop() {
//   setTimeout(() => {
//     // Your logic here
//     SIQO_loop();
//   }, delay);
// }

// console.log(window );








function SIQO_show_temp(target){
	var src = jQuery(target).find('[value="'+jQuery(target).val()+'"]').attr('img');
	var color = jQuery(target).find('[value="'+jQuery(target).val()+'"]').attr('color');

	jQuery(target).prev().val(jQuery(target).val());

	jQuery(target).parent().parent().find('.fotax_image_temp').attr('src',src);
	jQuery(target).parent().parent().find('.FOthermometer').attr('color',color);

	jQuery(target).parent().parent().find('.fotax_image_temp').css('display','block');
	jQuery(target).parent().parent().find('.fotemp_card').slideUp();
}



function Show_SIQO_Front_Float(){
	jQuery('#FO_Front_Float').css('bottom','0px');
	jQuery('#FO_Front_Float').css('opacity','1');
	document.body.classList.add('siqo-drawer-open');
	// jQuery('header').css('display','none');
	// jQuery('footer').css('display','none');
	SIQO_toggle_header_footer();
}

function Hide_SIQO_Front_Float(){
	jQuery('#FO_Front_Float').css('bottom','calc(-100% - 15px)');
	jQuery('#FO_Front_Float').css('opacity','0.5');
	document.body.classList.remove('siqo-drawer-open');
	// jQuery('header').css('display','');
	// jQuery('header').css('display','');
	SIQO_toggle_header_footer();
}

function Show_SIQOListRapidView(){
	jQuery('.SIQOListRapidView').css('left','0px');
	jQuery('.SIQOListRapidView').css('opacity','1');
	SIQO_set_theme_chrome( false );
	// SIQO_toggle_header_footer();
}

function Hide_SIQOListRapidView(){
	jQuery('.SIQOListRapidView').css('left','-200px');
	jQuery('.SIQOListRapidView').css('opacity','0');
	// jQuery('header').css('display','');
	// jQuery('header').css('display','');
	SIQO_toggle_header_footer();
}

function SIQO_Advanced_Prod_Card( input ){
	jQuery('.Advanced_Card').fadeIn();
	jQuery('.Advanced_Card_background').fadeIn();
	SIQO_set_theme_chrome( false );

	var AC_ID = jQuery(input).closest('.foProdCard').attr('foid');
	var AC_Name = jQuery(input).closest('.foProdCard').attr('foname');
	var Advanced_Card_gallery = jQuery(input).closest('.foProdCard').attr('fo_gallery');

	var AC_description = jQuery(input).closest('.foProdCard').attr('fo_description');

	var AC_tax_cat = jQuery(input).closest('.foProdCard').attr('fo_tax_cat');
	var AC_tax_tag = jQuery(input).closest('.foProdCard').attr('fo_tax_tag');
	var AC_tax_ing = jQuery(input).closest('.foProdCard').attr('fo_tax_ing');
	var AC_tax_allerg = jQuery(input).closest('.foProdCard').attr('fo_tax_allerg');

	var AC_foindex = jQuery(input).closest('.foProdCard').attr('foindex');
	var AC_tot = jQuery(input).closest('.foProdCard').attr('fo_tot');
	var AC_Variant = jQuery(input).closest('.foProdCard').find('.fovariantcont').clone();
	AC_Variant.show();

	var foware = jQuery(input).closest('.foProdCard').attr('foware');

	var fowarehouse = jQuery(input).closest('.foProdCard').find('.fowarehouse img').attr('color');

	jQuery('.AC_ID').empty();
	jQuery('.AC_Name').empty();
	jQuery('.AC_description').empty();
	jQuery('.AC_Variant').empty();
	jQuery('.AC_tot').empty();
	jQuery('.AC_foindex').empty();

	
	jQuery('.AC_ID').text(AC_ID);
	jQuery('.AC_Name').text(AC_Name);
	jQuery('.AC_description').text(AC_description);

	Advanced_Card_gallery = JSON.parse(Advanced_Card_gallery);
	if ( Advanced_Card_gallery == '' || Advanced_Card_gallery == null ) {
		jQuery('.FO_no_images').show();
	} else{
		jQuery('.FO_no_images').hide();
		if (jQuery('[fo_prod_target_id="'+AC_ID+'"]').length ) {
			jQuery('[fo_prod_target_id="'+AC_ID+'"]').show();
		} else{
			jQuery('.Advanced_Card_gallery').append('<div class="fo_cont_gall_img" fo_prod_target_id="'+AC_ID+'"></div>');

			jQuery(Advanced_Card_gallery).each(function(i,e){
				var img = '<img class="fo_gallery_img" src="'+e+'">';
				jQuery('.Advanced_Card_gallery [fo_prod_target_id="'+AC_ID+'"]').append(img);
			});
		}
	}

if (AC_tax_cat == '[]') {jQuery('.AC_tax_cat').hide();}else{jQuery('.AC_tax_cat').show();}
	AC_tax_cat = JSON.parse(AC_tax_cat);
	jQuery(AC_tax_cat).each(function(i,e){
		jQuery('.AC_tax [fo_tax_id="'+e+'"]').show();
	});
if (AC_tax_tag == '[]') {jQuery('.AC_tax_tag').hide();}else{jQuery('.AC_tax_tag').show();}
	AC_tax_tag = JSON.parse(AC_tax_tag);
	jQuery(AC_tax_tag).each(function(i,e){
		jQuery('.AC_tax [fo_tax_id="'+e+'"]').show();
	});
if (AC_tax_ing == '[]') {jQuery('.AC_tax_ing').hide();}else{jQuery('.AC_tax_ing').show();}
	AC_tax_ing = JSON.parse(AC_tax_ing);
	jQuery(AC_tax_ing).each(function(i,e){
		jQuery('.AC_tax [fo_tax_id="'+e+'"]').show();
	});
if (AC_tax_allerg == '[]') {jQuery('.AC_tax_allerg').hide();}else{jQuery('.AC_tax_allerg').show();}
	AC_tax_allerg = JSON.parse(AC_tax_allerg);
	jQuery(AC_tax_allerg).each(function(i,e){
		jQuery('.AC_tax [fo_tax_id="'+e+'"]').show();
	});
	jQuery('.AC_foindex').val(AC_foindex);

	jQuery('.AC_tot').text(AC_tot);
	jQuery('.AC_Variant').append(AC_Variant);

	jQuery('.Advanced_Card .fowarehouse').attr('foware', foware); 
	jQuery('.Advanced_Card .fowarehouse img').attr('color', fowarehouse);
}

function SIQO_Advanced_Prod_Card_hide( target ){
	jQuery('.Advanced_Card').hide();
	jQuery('.Advanced_Card_background').fadeOut();
	// jQuery('header').css('display','');
	// jQuery('footer').css('display','');
	SIQO_toggle_header_footer();

	jQuery('.AC_ID').text('');
	jQuery('.AC_Name').text('');
	jQuery('.AC_description').text('');

	jQuery('.AC_foindex').val('');

	jQuery('.FOAdvIngredProdTab').hide();
	jQuery('.fo_cont_gall_img').hide();

	jQuery('.AC_tot').text('');
	jQuery('.AC_Variant').empty();
}

function SIQO_Advanced_Prod_Card_hide_all(){
	jQuery('.Advanced_Card').hide();
	jQuery('.Advanced_Card_background').hide();
}

function SIQO_toggle_Favourite( input ){
	jQuery('.SIQO_favourites_container').slideToggle();
	if (jQuery(input).find('span').hasClass('dashicons-arrow-down-alt2')) {
		jQuery(input).find('span').removeClass('dashicons-arrow-down-alt2');
		jQuery(input).find('span').addClass('dashicons-arrow-up-alt2');
	} else{
		jQuery(input).find('span').removeClass('dashicons-arrow-up-alt2');
		jQuery(input).find('span').addClass('dashicons-arrow-down-alt2');
	}
	
}


// if ( !jQuery('.fothermo').is(':focus') ) {
// jQuery(this).hide();
// }

document.addEventListener('click', function handleClickOutsideBox(event) {
//   const box = document.getElementById('FO_Front_Float');
// console.log(event.target);
//   if (!box.contains(event.target)) {
//     box.style.display = 'none';
//   }

	// jQuery('.fobox').each(function(i,e){
		// if ( !jQuery.contains(event.target, jQuery('#products_container') ) ) {
		// 	jQuery('.fobox').hide();
		// 	console.log('no');
		// } else{
		// 	console.log('si');
		// }
	// });

});





function SIQO_reorder_story(){
	jQuery('.fo_story').each(function(i,e){
		jQuery(e).insertBefore('.fo_tab_prod[fo_index_story="'+jQuery(e).attr('fo_order_id')+'"]:first');
	});
	
}






function SIQO_check_warehouse(item){
	if (jQuery(item).closest('.foProdCard').attr('foware')>0 || jQuery(item).closest('.Advanced_Card').find('.fowarehouse').attr('foware')>0) {
		SIQO_ajax_Add_Item_to_Order(item);
		jQuery(item).closest('.foProdCard').find('.fovariation_card').slideUp();
	}else{
		SIQO_alert( '', jQuery('#FO_warehouse_alert').text() );
		// alert(jQuery('#FO_warehouse_alert').text());
		// return false;
	}
}

function SIQO_ajax_selectVarBefore_Add_Item_to_Order(item){
	//if (jQuery(item).closest('.foProdCard').attr('fovariations') != '') {
		//jQuery(item).closest('.foProdCard').find('.fovariation_card').slideDown();
	//} else{
		SIQO_check_warehouse(item);
	//}
}

function SIQO_ajax_selectVarAfter_Add_Item_to_Order(item){
	var check = true;
	// jQuery(item).closest('.foProdCard').find('.fovariant select').each(function(i,e){
	// 	if ( jQuery(e).val() == '') { check = false; }
	// });
	if ( check ) {
		SIQO_check_warehouse(item);
	} else{
	// SIQO_alert( '', jQuery('#FO_select_variant_alert').text() );
		// alert(jQuery('#FO_select_variant_alert').text());
		// return false;
	}
}
function SIQO_ajax_Remove_Item_to_Order( target ) {
	jQuery(target).closest('.foProdCard').remove();
	jQuery('#FOProdNumber').text( parseInt(jQuery('#FOProdNumber').text()) - 1 );
	jQuery('#FO_order_live_count').text( parseInt(jQuery('#FO_order_live_count').text()) - 1 );
	jQuery('#FOProdNumberMenu').text( parseInt(jQuery('#FOProdNumberMenu').text()) - 1 );
}
function SIQO_ajax_Add_Item_to_Order(item){
	var id, image, prod, copy;
	if (jQuery('.AC_ID').text()!='') {
		prod = jQuery('.foProdCard[foid="'+jQuery('.AC_ID').text()+'"][fo_menu_prod="fo_menu_prod"]');
	} else{
		prod = jQuery(item).closest('.foProdCard[fo_menu_prod="fo_menu_prod"]');
	}
	var current_index = jQuery('#FO_order_index').val();
	var stringToAdd = '['+current_index+']';

	id = prod.attr('foid');
	image = prod.find('img').attr('src');

	copy = prod.clone();

	copy.find('.foadd').attr('onclick', 'SIQO_ajax_Remove_Item_to_Order(this);');
	copy.find('.foadd').text('-');
	copy.find('.fovariation_card .foadd').remove();

	copy.find('.foheart').remove();

	copy.attr('fo_menu_prod','fo_summary_prod');

	copy.find('.fovariation_card').slideUp();

//assign unique index
	copy.attr('foindex', current_index);
	copy.find('input, select, textarea').each(function(i,e){
		if ( /\d/.test(jQuery(e).attr('name').substr(1, 2)) ) {
			jQuery(e).attr('name', '['+parseInt(current_index + 1)+']'+jQuery(e).attr('name'));
		} else{
			jQuery(e).attr('name', stringToAdd+jQuery(e).attr('name'));
		}
	});

	copy.find('select').each(function(i,e){
		jQuery(e).find('option[value="'+jQuery(e).attr('value')+'"]').attr('selected','selected');
	});

	jQuery('#FOProdNumber').text( parseInt(jQuery('#FOProdNumber').text()) + 1 );
	jQuery('#FO_order_live_count').text( parseInt(jQuery('#FO_order_live_count').text()) + 1 );

	jQuery('.FO_show_order_summary').addClass('foBorderPulse');
	jQuery('.FO_show_order_summary img').attr('src', image);
	jQuery('.FO_show_order_summary img').show();

	jQuery('#FO_sum_order').append( copy );

	jQuery('#FO_order_index').val( parseInt(current_index) + 1 );
}

function SIQO_variant_set(input){
	var prod = jQuery('.foProdCard[foid="'+jQuery('.AC_ID').text()+'"][foindex="'+jQuery('.AC_foindex').val()+'"]');

	prod.find('select[name="'+jQuery(input).attr('name')+'"]').attr('value', jQuery(input).find('option[value="'+jQuery(input).val()+'"]').val() );

	prod.find('select[name="'+jQuery(input).attr('name')+'"] option').removeAttr('selected');
	prod.find('select[name="'+jQuery(input).attr('name')+'"] option[value="'+jQuery(input).val()+'"]').attr('selected','selected');

	jQuery(input).attr('value', jQuery(input).find('option[value="'+jQuery(input).val()+'"]').val());

	var fo_price_to_add = parseFloat(jQuery(input).find('option[value="'+jQuery(input).val()+'"]').attr('fo_price_to_add'));
	var fo_price = parseFloat(jQuery(input).attr('fo_price'));

	var final_price = parseFloat( fo_price + fo_price_to_add ).toFixed(2);
	//jQuery(input).attr('fo_price', );

jQuery('.AC_tot').text( final_price + ' ' + jQuery('#FO_woo_currency_sym').text() );
	prod.find('input[fo_tab_target="price"]').val(final_price).attr('regularPrice', fo_price).attr('price_added', fo_price_to_add);
	//SIQO_show_variant_tag(input);
}

function SIQO_show_variant_tag(input){
	var attr = ( jQuery(input).attr('founivariant')!= null )? jQuery(input).attr('founivariant') : jQuery(input).attr('foadvariant');
	jQuery(input).closest('.foProdCard').find(`.fovariantag_container [founivariant='`+attr+`']`)
		.each(function(i,e){
			// console.log( jQuery(e).attr('founitag') );
		if ( jQuery(input).val() != '' && jQuery(e).attr('founitag') == jQuery(input).val() ) {
			jQuery(e).show();
		} else{
			jQuery(e).hide();
		}
	});
}




function SIQO_validate_order_form_ajax( target ){
	if(jQuery('#SIQOSetting_UserLoggedIn').text() == 0) {
        event.preventDefault();
        SIQO_alert( '', jQuery('#FO_access_alert').text() );
        // alert('Per poter effettuare ordini su questa pagina, é neccessario Effettuare l\'accesso!');
		Hide_SIQO_Front_Float();
		jQuery('.FO_logIn_popUp').fadeIn();
		return false;
    } else{
		// if ( jQuery(target).parent().find('#table_name').val() <= 0 ) {
		// 	event.preventDefault();
		// 	alert('seleziona il numero del tavolo');
		// 	return false;
		// } else {
			jQuery('.FOloadingMessage').fadeIn();
			// SIQO_assign_index_to_ajax_inputs(target);
			SIQO_submit_order_ajax_form(target);
		// }
	}
}
function SIQO_assign_index_to_input(input){
	// event.preventDefault();
	var table = jQuery('#FO_sum_order').find('.foProdCard');

	table.each(function(I,E){
		var foindex = jQuery(E).attr('foindex');
		var stringToAdd = '['+foindex+']';
// console.log(jQuery(E).find('input, textarea'));
		jQuery(E).find('input, textarea').each(function(i,e){
			var name = jQuery(e).attr('name');
			var newName = stringToAdd+name;
			jQuery(e).attr('name', newName );
			console.log(newName);
		});
	});
}

function SIQO_assign_index_to_ajax_inputs(){
	// event.preventDefault();
	var table = jQuery('#FO_sum_order').find('.foProdCard');

	table.each(function(I,E){
		var foindex = jQuery(E).attr('foindex');
		var stringToAdd = '['+foindex+']';
// console.log(jQuery(E).find('input, textarea'));
		jQuery(E).find('input, textarea').each(function(i,e){
			var name = jQuery(e).attr('name');
			var newName = stringToAdd+name;
			jQuery(e).attr('name', newName );
			console.log(newName);
		});
	});
}

function SIQO_submit_order_ajax_form(target){
	var table = jQuery('#FO_sum_order').find('.foProdCard');
	var foserial = jQuery(table).find('input, textarea, select').serializeArray();
	// foserial.filter(function(e){return e});
	var foserialmap = foserial.map(({ name, value }) => ({ [name]: value }));

foserialmap = foserial.map(item => {
    var container = {};
    container[item.name] = item.value;
    return container;
});

console.log(foserialmap);
	console.log(' order submitted sucessfully !!! ');
	var previous_error = jQuery('#order_actions').find('.siqo-order-error').first();
	if ( previous_error.length ) {
		previous_error.text('');
		previous_error.get(0).style.setProperty( 'display', 'none', 'important' );
	}
		jQuery.ajax({
		type: 'POST',
		url: ( typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url( siqo_ajax_view_orders_vars.ajaxurl ) : siqo_ajax_view_orders_vars.ajaxurl ),
		data: {
		    action: 'SIQO_submit_order_ajax',
		    nonce: siqo_ajax_view_orders_vars.nonce,
		    t: jQuery('input[name="t"]').val(),
		    table_id: jQuery('[name="table_name_cpt"]').val(),
		    table_name_cpt: jQuery('[name="table_name_cpt"] option:selected').text().trim(),
		    order_note: jQuery('#orderNote').val(),
		    foserial: foserial,
		    foserialmap: foserialmap,
		    _siqononce_front_order_ajax: jQuery('input[name="_siqononce_front_order_ajax"]').val()
		    // obj: obj,
		},
		success: function (response) {
			console.log(response);
				jQuery('#FO_sum_order').empty();

				jQuery('#FOProdNumber').text( 0 );
				jQuery('#FO_order_live_count').text( 0 );
				jQuery('.FO_show_order_summary').removeClass('foBorderPulse');
				jQuery('.FO_show_order_summary img').attr('src', '');
				jQuery('.FO_show_order_summary img').hide();
				jQuery('#orderNote').empty();
				Hide_SIQO_Front_Float();
				jQuery('.FOloadingMessage').stop(true, true).fadeOut();

				if ( response && response.order_id ) {
					var trackedId = parseInt( String( response.order_id ).replace( /[^0-9]/g, '' ), 10 );
					if ( trackedId ) {
						siqo_menu_track_order( trackedId );
					}
				}
			return;
		}
	}).fail(function (xhr) {
		console.log(xhr);
		var msg = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ? xhr.responseJSON.data.message : (xhr.responseJSON && xhr.responseJSON.data && typeof xhr.responseJSON.data === 'string' ? xhr.responseJSON.data : '');
		jQuery('.FOloadingMessage').stop(true, true).fadeOut();
		var submit_button = jQuery('#submit_order');
		submit_button.removeClass('disabled fo_disabled').css({ 'pointer-events': '', 'opacity': '' });
		if ( msg ) {
			var error_box = jQuery('#order_actions').find('.siqo-order-error').first();
			if ( ! error_box.length ) {
				error_box = jQuery('<p class="siqo-order-error" role="alert" style="color:#b32d2e;margin:6px 0;font-size:14px;"></p>');
				submit_button.before( error_box );
			}
			error_box.text( msg );
			error_box.get(0).style.setProperty( 'display', 'block', 'important' );
		}
	});
}


function siqo_menu_t( it, en ) {
	return ( 'en' === String( window.SIQO_MENU_LANG || 'it' ) ) ? en : it;
}

jQuery( document ).on( 'click', '[data-siqo-lang]', function () {
	var lang = String( jQuery(this).attr( 'data-siqo-lang' ) || 'it' );
	document.cookie = 'siqo_menu_lang=' + encodeURIComponent( lang ) + ';path=/;max-age=31536000;SameSite=Lax';
});

function siqo_menu_track_order( orderId ) {
	var tracker = document.getElementById( 'siqo-order-tracker' );
	if ( ! tracker || ! orderId ) {
		return;
	}
	tracker.hidden = false;
	window.siqoMenuTrackedOrder = orderId;
	siqo_menu_poll_status( orderId );

	window.clearInterval( window.siqoMenuTrackTimer );
	window.siqoMenuTrackTimer = window.setInterval(function () {
		siqo_menu_poll_status( orderId );
	}, 20000 );
}

function siqo_menu_poll_status( orderId ) {
	var nonce = jQuery( 'input[name="_siqononce_front_order_ajax"]' ).val();
	var tableKey = jQuery( 'input[name="t"]' ).val();
	var vars = window.siqo_ajax_view_orders_vars || {};
	var ajaxUrl = vars.ajaxurl || '';
	ajaxUrl = typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url( ajaxUrl ) : ajaxUrl;

	if ( ! orderId || ! nonce || ! tableKey || ! ajaxUrl ) {
		return;
	}

	jQuery.post(
		ajaxUrl,
		{
			action: 'siqo_menu_order_status',
			nonce: nonce,
			order_id: orderId,
			t: tableKey
		},
		function ( response ) {
			if ( ! response || ! response.success || ! response.data ) {
				return;
			}
			var data = response.data;
			var tracker = document.getElementById( 'siqo-order-tracker' );
			if ( ! tracker ) {
				return;
			}
			var symbol = jQuery( '#FO_woo_currency_sym' ).text() || '€';
			var total = Number( data.total || 0 ).toFixed( 2 ) + symbol;

			jQuery( '[data-siqo-tracker-id]' ).text( siqo_menu_t( 'Ordine #', 'Order #' ) + data.order_id );
			var $stage = jQuery( '[data-siqo-tracker-stage]' );
			var stageLabelsEn = { new: 'Waiting', in_progress: 'Preparing', ready: 'Ready', served: 'Served' };
			var stageLabel = ( 'en' === String( window.SIQO_MENU_LANG || 'it' ) && stageLabelsEn[ data.stage ] ) ? stageLabelsEn[ data.stage ] : ( data.stage_label || data.stage );
			$stage.text( stageLabel ).attr( 'data-stage', data.stage );
			jQuery( '[data-siqo-tracker-meta]' ).text( data.items + ' ' + siqo_menu_t( 'articoli', 'items' ) + ' · ' + total );

			var order = [ 'new', 'in_progress', 'ready', 'served' ];
			var current = order.indexOf( data.stage );
			if ( current < 0 ) {
				current = 0;
			}
			jQuery( '[data-siqo-tracker-step]' ).each(function () {
				var idx = order.indexOf( jQuery(this).attr( 'data-siqo-tracker-step' ) );
				jQuery(this).toggleClass( 'is-done', idx <= current );
			});

			if ( data.stage === 'served' ) {
				window.clearInterval( window.siqoMenuTrackTimer );
				jQuery( '.siqo-tracker-hint' ).text( siqo_menu_t( 'Ordine consegnato. Buon appetito!', 'Order delivered. Enjoy your meal!' ) );
			}
		}
	);
}

function SIQO_order_list_ajax(item){
	if ( jQuery(item).closest('.SIQO_flash_list_order_container').find('#table_name').val() <= 0 && 
			jQuery(item).closest('.SIQO_flash_list_order_container').find('[name="table_name_cpt"]').val() <= '' ) {
		event.preventDefault();
		alert(jQuery('#folist_order_table_mex').text());
		return false;
	} else {
		jQuery(item).closest('.SIQO_flash_list_order_container').find('.FOloadingCardPublic').fadeIn();
		jQuery(item).closest('.SIQO_flash_list_order_container').find('.FO_list_height').val('');
		jQuery(item).closest('.SIQO_flash_list_order_container').find('.FO_target_search').hide();
		var table = jQuery(item).closest('.SIQO_flash_list_order_container').find('.SIQO_order_list_summary');

		var foserial = jQuery(table).find('input, textarea').serializeArray();
		var foserialmap = foserial.map(({ name, value }) => ({ [name]: value }));
	foserialmap = foserial.map(item => {
	    var container = {};
	    container[item.name] = item.value;
	    return container;
	});
	console.log(foserialmap);
		// console.log(' order submitted sucessfully !!! ');
			jQuery.ajax({
			type: 'POST',
			url: ( typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url( siqo_ajax_view_orders_vars.ajaxurl ) : siqo_ajax_view_orders_vars.ajaxurl ),
			data: {
			    action: 'SIQO_flash_list_order_ajax',
			    nonce: siqo_ajax_view_orders_vars.nonce,
			    table_name: jQuery('input[name="table_name"]').val(),
			    table_surname: jQuery('select[name="table_surname"]').val(),
			    table_name_cpt: jQuery('select[name="table_name_cpt"]').val(),
			    order_note: jQuery('textarea[name="order_note"]').val(),
			    foserial: foserial,
			    foserialmap: foserialmap,
			    _siqononce_flash_list_order: jQuery('input[name="_siqononce_flash_list_order"]').val(),
			},
			success: function (response) {
				console.log(response);
					jQuery('.SIQO_order_list_summary').empty();

					jQuery('input[name="discount"]').val( 0 );
					jQuery('input[name="table_name"]').val( 0 );
					jQuery('select[name="table_name_cpt"]').val('');
					jQuery('select[name="table_surname"]').val('');

					jQuery('.FO_summ_tot span').text('0');
					jQuery('.FONum_products').text('0');

					jQuery('.SIQO_flash_list_order_container').find('.FOloadingCardPublic').fadeOut();
				return;
			}
		});
	}
}


function SIQO_order_list(item){
	var price = parseFloat(jQuery(item).attr('foprice'));
	var tot = parseFloat(jQuery('.FO_summ_tot span').text());
	var NumProd = parseInt(jQuery('.FONum_products').text());

	jQuery('.FO_summ_tot span').text( parseFloat(tot + price).toFixed(2) );

 if (jQuery('.FO_summ_tot span').text()=='NaN') { jQuery('.FO_summ_tot span').text('0') }

	var copy = jQuery(item).clone();
copy.removeClass('FO_target_search');

	copy.find('.FO_list_price').show();
	copy.find('.FO_clear_target').show();
	copy.find('.FO_clear_target').attr('onclick','SIQO_order_list_remove(jQuery(this).parent());jQuery(this).parent().remove();');
	copy.find('input').attr('name', '['+NumProd+']'+copy.find('input').attr('name') );
	copy.attr('onclick','');
	jQuery(item).closest('.SIQO_flash_list_order_container').find('.SIQO_order_list_summary').append(copy);

	jQuery('.FONum_products').text( parseInt(parseInt(NumProd) + 1) );
}

function SIQO_add_new_customer( item ){
	var fo_cu_name = jQuery(item).find('.N_customer_name').val();
	var fo_cu_mail = jQuery(item).find('.N_customer_mail').val();
	var fo_cu_phone = jQuery(item).find('.N_customer_phone').val();

	if (fo_cu_name == '') {
		SIQO_alert( '', jQuery('#fo_tab_new_customer_error_name_text').text());return;}
	if (fo_cu_mail == '' && fo_cu_phone == '' ) {
		SIQO_alert( '', jQuery('#fo_tab_new_customer_error_mail_phone_text').text());return;}
	
	var input = jQuery(item).find('input').clone();
	input.removeClass('fot_pay_input');
	input.attr('type','hidden');

	var copy = jQuery('.FO_exemple_customer_card').clone();
	copy.removeClass('FO_exemple_customer_card');
	copy.removeClass('FO_example');
	copy.css('display','flex');
	copy.css('backgroundColor','var(--fo-high-color)');

	copy.find('.FO_pay_customer_name').text(fo_cu_name);
	copy.find('.FO_pay_customer_mail').text(fo_cu_mail);
	copy.find('.FO_pay_customer_phone').text(fo_cu_phone);

	copy.append(input);
	
	console.log(copy);
	jQuery('.FO_customers_container').empty();
	jQuery('.FO_customers_container').append(copy);
	SIQO_refresh_pay_discounts();
	siqo_pay_quote_coupons();
	console.log(jQuery('.FO_customers_container input').serializeArray());
}

function SIQO_pay_customer_list(item){
	console.log(item);
	var fo_u_id = jQuery(item).attr('fo_u_id');
	var fo_u_name = jQuery(item).attr('fo_u_name');
	var fo_u_mail = jQuery(item).attr('fo_u_mail');
	var fo_u_phone = jQuery(item).attr('fo_u_phone');
	var fo_u_since = jQuery(item).attr('fo_u_since');
	var fo_u_aurl = jQuery(item).attr('fo_u_aurl');

	var input = jQuery(item).find('input').clone();

	var copy = jQuery('.FO_exemple_customer_card').clone();
copy.removeClass('FO_exemple_customer_card');
copy.removeClass('FO_example');
copy.css('display','flex');

	copy.find('.FO_pay_customer_id').text(fo_u_id);
	copy.find('.FO_pay_customer_name').text(fo_u_name);
	copy.find('.FO_pay_customer_mail').text(fo_u_mail);
	copy.find('.FO_pay_customer_phone').text(fo_u_phone);

	copy.prepend(fo_u_aurl);
	copy.append(input);
	
	console.log(copy);
	jQuery('.FO_customers_container').empty();
	jQuery('.FO_customers_container').append(copy);
	SIQO_refresh_pay_discounts();
	siqo_pay_quote_coupons();
	console.log(jQuery('.FO_customers_container input').serializeArray());
}

function SIQO_order_list_remove(item){
	var price = parseFloat(jQuery(item).attr('foprice'));
	var tot = parseFloat(jQuery('.FO_summ_tot span').text());
	var NumProd = jQuery('.FONum_products').text();

	jQuery('.FO_summ_tot span').text( parseFloat(tot - price).toFixed(2) );
	jQuery('.FONum_products').text( parseInt(NumProd - 1) );
 // if (jQuery('.FO_summ_tot span').text()=='NaN') { jQuery('.FO_summ_tot span').text('0') }
 	
}

function SIQO_order_discount_list(item, qtyTarget){
	var price = parseFloat(jQuery(qtyTarget).val());
	var tot = parseFloat(jQuery('.FO_summ_tot span').text());
var NumProd = parseInt(jQuery('.FONum_products').text());

	var copy = jQuery(item).parent().find('.FO_list_prod_summ').clone();
	copy.css('display','');
	copy.attr('foprice', price);
	copy.find('.FO_list_price').text( parseFloat(price).toFixed(2) );
	copy.find('input').attr('name', '['+NumProd+']'+copy.find('input').attr('name') );
	copy.find('input').val( price );

	jQuery(item).closest('.SIQO_flash_list_order_container').find('.SIQO_order_list_summary').append(copy);

	jQuery('.FO_summ_tot span').text( parseFloat(tot + price).toFixed(2) );
	jQuery('.FONum_products').text( parseInt(parseInt(NumProd) + 1) );
 	
}















function SIQO_add_value_to_input( value, target ){
	jQuery(target).val(parseFloat(parseFloat(jQuery(target).val()) + parseFloat(value)).toFixed(2));
}



function SIQO_filter_tab_product( slug_target ){
	jQuery('.fo_column_products .fo_tab_prod').hide();
	jQuery('.fo_column_products .fo_tab_prod[fomacrocat="'+slug_target+'"]').show();
}

function siqo_filter_tab_story( input, slug_target ){
	jQuery('.fo_tab_prod').removeClass('fo_tab_prod_story');
	jQuery('.fo_order_table_story').removeClass('fo_tab_prod_story');
	jQuery('.fo_column_story .fo_tab_prod').removeClass('fo_tab_prod_story');
	jQuery('.fo_column_story .fo_tab_prod').hide();
	jQuery(input).addClass('fo_tab_prod_story');
	if (slug_target == 'all') {
		jQuery('.fo_column_story .fo_tab_prod[fotableid="'+jQuery(input).attr('fotableid')+'"]').show();
		jQuery('.fo_column_story .fo_tab_prod[fotableid="'+jQuery(input).attr('fotableid')+'"]').addClass('fo_tab_prod_story');
	}else{
		jQuery('.fo_column_story .fo_tab_prod[fo_index_story="'+slug_target+'"]').show();
		jQuery('.fo_column_story .fo_tab_prod[fotableid="'+jQuery(input).attr('fotableid')+'"][fo_index_story="'+jQuery(input).attr('fo_order_id')+'"]').addClass('fo_tab_prod_story');
	}
	SIQO_calc_totals();
}
function SIQO_filter_tab_variant( input, slug_target ){
	/*
	 * Tocco solo le card che hanno davvero una selezione attiva.
	 * Prima si faceva removeClass su TUTTI i .fo_tab_prod (92+ prodotti):
	 * ogni click invalidava lo stile dell'intera griglia e sul telefono
	 * costava centinaia di millisecondi.
	 */
	jQuery('.fo_tab_prod_selected, .fo_tab_prod_modify')
		.removeClass('fo_tab_prod_selected fo_tab_prod_modify');

	if (jQuery(input).attr('fo_type') == 'new') {
		jQuery(input).addClass('fo_tab_prod_selected');
	}else if (jQuery(input).attr('fo_type') == 'modify') {
		jQuery(input).addClass('fo_tab_prod_modify');
	}else if (jQuery(input).attr('fo_type') == 'story') {
		jQuery(input).addClass('fo_tab_prod_story');
	}else {
		// jQuery(input).addClass('fo_tab_prod_selected');
	}

//fix the params -----------------------------------
	jQuery('.fo_actual_prod').text(jQuery(input).attr('foprodid'));
	jQuery('.fo_actual_index').text(jQuery(input).attr('fo_index'));
	jQuery('.fo_actual_index_story').text(jQuery(input).attr('fo_index_story'));

	/*
	 * Aggiunta di un prodotto nuovo: prima si inserisce la riga nel carrello
	 * (operazione breve), poi si aggiorna il pannello varianti/note/opzioni
	 * nel frame successivo. Così l'articolo compare subito nel riepilogo e
	 * il lavoro pesante non blocca il paint.
	 */
	if ( jQuery(input).attr('fo_type') == 'new' ) {
		siqo_tab_add_product_to_order();
		SIQO_calc_totals();

		var siqoPanelInput = input;
		var siqoPanelSlug  = slug_target;
		window.requestAnimationFrame(function () {
			window.setTimeout(function () {
				SIQO_update_selected_panel(siqoPanelInput, siqoPanelSlug);
			}, 0);
		});
		return;
	}

	SIQO_update_selected_panel(input, slug_target);
}

function SIQO_update_selected_panel(input, slug_target) {
//variant -------------------------------------------
	jQuery(input).find('[fo_tab_target="variante"]').each(function(i,e){
		if (jQuery(e).val() == '') {
			jQuery('.fo_tab_variantcont[foprodidtarget="'+slug_target+'"]').find('input[fovariant="'+jQuery(e).attr('fovariant')+'"]').prop('checked', false);
		}else{
			jQuery('.fo_tab_variantcont[foprodidtarget="'+slug_target+'"]').find('input[fovariant="'+jQuery(e).attr('fovariant')+'"][value="'+jQuery(e).val()+'"]').prop('checked', true);
		}
	});
	jQuery('.fo_tab_variantcont[foprodidtarget="'+slug_target+'"]').attr('fo_modificable',jQuery(input).attr('fo_modificable') );
	/*
	 * Nascondo solo il pannello varianti precedente, non tutti.
	 * Uso `style.display` diretto: jQuery.show()/hide() leggono
	 * getComputedStyle e forzano un ricalcolo completo dello stile a ogni
	 * click (era la voce più pesante del profilo su mobile).
	 */
	if ( window.__siqoVariantPanel && window.__siqoVariantPanel !== String( slug_target ) ) {
		var prevVariantPanel = document.querySelector('.fo_tab_variantcont[foprodidtarget="'+window.__siqoVariantPanel+'"]');
		if ( prevVariantPanel ) { prevVariantPanel.style.display = 'none'; }
	}
	window.__siqoVariantPanel = String( slug_target );
	var activeVariantPanel = document.querySelector('.fo_tab_variantcont[foprodidtarget="'+slug_target+'"]');
	if ( activeVariantPanel ) { activeVariantPanel.style.display = ''; }

//temperature --------------------------------------
	var tempValue = jQuery(input).find('[fo_tab_target="Temperature"]').val();
	var tempPanel = jQuery('.FO_flash_tab_temperature[foprodidtarget="'+slug_target+'"]');
	tempPanel.find('input').prop('checked', false);
	tempPanel.find('.fo_button_thin').removeClass('is-selected').attr('data-siqo-temp-on', '0');
	if ( tempValue ) {
		var $tempInput = tempPanel.find('input[value="'+tempValue+'"]');
		$tempInput.prop('checked', true).closest('.fo_button_thin').addClass('is-selected').attr('data-siqo-temp-on', '1');
	}
	tempPanel.attr('fo_modificable',jQuery(input).attr('fo_modificable') );
	if ( window.__siqoTempPanel && window.__siqoTempPanel !== String( slug_target ) ) {
		var prevTempPanel = document.querySelector('.FO_flash_tab_temperature[foprodidtarget="'+window.__siqoTempPanel+'"]');
		if ( prevTempPanel ) { prevTempPanel.style.display = 'none'; }
	}
	window.__siqoTempPanel = String( slug_target );
	if ( tempPanel[0] ) { tempPanel[0].style.display = ''; }

//name ---------------------------------------------
	var name = jQuery(input).find('.FO_prod_name_manage').text();
	var order_text = 'ORD n°'+jQuery(input).attr('fo_index_story')+'  |  ';
	if ( parseInt(jQuery(input).attr('fo_index_story')) >= 999999 ) { order_text = '' }
	jQuery('.fo_col_2_name').text( order_text + name );

//price --------------------------------------------
	var price = jQuery(input).find('[fo_tab_target="price"]').val();
		if (price==''||price==null||!price) {price = 0.00}
	jQuery('.fo_tab_price').attr('fo_modificable',jQuery(input).attr('fo_modificable') );
	jQuery('.fo_tab_price').text( parseFloat(price).toFixed(2));
	jQuery('.fo_tab_price').attr('fo_status_modify','false');

	// jQuery(input).attr('foprodtot', slug_target );
	jQuery('.fo_tab_price').attr('fo_actual_prod', slug_target );
	jQuery('.fo_tab_price').attr('fo_actual_index', jQuery(input).attr('fo_index') );

	jQuery('.fo_tab_reset_price').attr('fovalue', parseFloat(jQuery(input).attr('foprodtot')).toFixed(2) );

//qty --------------------------------------------------
	/*
	 * Quantità anche per gli articoli flash (Special/Bar/Bevande): è una voce
	 * normale, può essere ordinata in più pezzi. Lo sconto invece resta senza
	 * quantità, perché è un importo, non un articolo.
	 */
	if ( jQuery(input).attr('fo_special') == 'Sconto' ) {
		var qtyPanelHide = document.querySelector('.FO_flash_tab_qty');
		if ( qtyPanelHide ) { qtyPanelHide.style.display = 'none'; }
	} else {
		var qtyPanelShow = document.querySelector('.FO_flash_tab_qty');
		if ( qtyPanelShow ) { qtyPanelShow.style.display = ''; }
	}
	jQuery('.fo_target_qty_prod').val(jQuery(input).find('[fo_tab_target="qty"]').val());
	jQuery('.fo_target_qty_prod').attr('fo_modificable',jQuery(input).attr('fo_modificable'));

//note -------------------------------------------------
	/* `.empty()` non serve: `.val()` sostituisce già il contenuto e in più
	   scatenava i listener DOMSubtreeModified legacy a ogni click. */
	jQuery('.fo_target_note_prod').val(jQuery(input).find('[fo_tab_target="note"]').val());
	jQuery('.fo_target_note_prod').attr('fo_modificable',jQuery(input).attr('fo_modificable'));
	var notePanelEl = document.querySelector('.FO_flash_tab_note');
	if ( notePanelEl ) { notePanelEl.style.display = ''; }

//modifiche ---------------------------------------------
	jQuery('.fo_target_item_note_prod').val(jQuery(input).find('[fo_tab_target="item_note"]').val());
	jQuery('.fo_target_item_note_prod').attr('fo_modificable',jQuery(input).attr('fo_modificable'));
	var itemNotePanelEl = document.querySelector('.FO_flash_tab_item_note');
	if ( itemNotePanelEl ) { itemNotePanelEl.style.display = ''; }

//opzioni rapide -----------------------------------------
	if ( window.__siqoOptionsPanel && window.__siqoOptionsPanel !== String( slug_target ) ) {
		var prevOptionsPanel = document.querySelector('.FO_flash_tab_quick_options[foprodidtarget="'+window.__siqoOptionsPanel+'"]');
		if ( prevOptionsPanel ) { prevOptionsPanel.style.display = 'none'; }
	}
	window.__siqoOptionsPanel = String( slug_target );
	var optPanel = jQuery('.FO_flash_tab_quick_options[foprodidtarget="'+slug_target+'"]');
	var optValue = ( jQuery(input).find('[fo_tab_target="options"]').val() || '' ).split(',');
	optPanel.find('input[type="checkbox"]').each(function(){
		var checked = optValue.indexOf( jQuery(this).val() ) !== -1;
		jQuery(this).prop('checked', checked).closest('.fo_button_thin').toggleClass('is-selected', checked);
	});
	optPanel.attr('fo_modificable',jQuery(input).attr('fo_modificable'));
	if ( optPanel[0] ) { optPanel[0].style.display = ''; }

//nome articolo (solo articoli flash: Special/Bar/Bevande…)
	/*
	 * Il campo "Nome articolo" serve solo agli articoli generici del tastierino.
	 * Prima lo si mostrava in base a `fo_special == 'Special'`, ma è un
	 * attributo fragile (Sconto lo usa per altro e i cloni possono ereditarlo).
	 * La condizione vera è: la riga ha il campo nascosto `generic_name`.
	 */
	var $genericName = jQuery(input).find('[fo_tab_target="generic_name"]');
	var isGeneric = $genericName.length > 0;
	var genericPanelEl = document.querySelector('.FO_flash_tab_generic_name');
	if ( genericPanelEl ) { genericPanelEl.style.display = isGeneric ? '' : 'none'; }
	jQuery('.fo_target_generic_name')
		.val( isGeneric ? ( $genericName.val() || '' ) : '' )
		.attr('fo_modificable', jQuery(input).attr('fo_modificable'));

	SIQO_calc_totals();
	if ( jQuery(input).attr('fo_modificable') == 'false' ) {
		jQuery('.FO_flash_tab_column input[type="radio"]').attr('onclick','return false;');
		jQuery('.fo_target_note_prod, .fo_target_qty_prod, .fo_target_item_note_prod').attr('disabled',true);
		jQuery('.fo_tab_col_2, .fo_tab_col_3').removeClass('FO_new_background');
		jQuery('.fo_tab_col_2, .fo_tab_col_3').addClass('FO_story_background');
	} else{
		jQuery('.FO_flash_tab_column input[type="radio"]').attr('onclick','');
		jQuery('.fo_target_note_prod, .fo_target_qty_prod, .fo_target_item_note_prod').attr('disabled',false);
		jQuery('.fo_tab_col_2, .fo_tab_col_3').removeClass('FO_story_background');
		jQuery('.fo_tab_col_2, .fo_tab_col_3').addClass('FO_new_background');
	}
}

function SIQO_calc_totals(){
	var tot_r = 0.00;
	jQuery('.fo_column_riepilogo .fo_tab_prod').each(function(i,e){
		var temp_r_price = 0.00;
		var qty_r = parseFloat(jQuery(e).find('[fo_tab_target="qty"]').val());
			if (qty_r==''||qty_r==null) {qty_r = 1}
		// if (jQuery(e).find('[fo_tab_target="price"]').val()!='') {
		var temp_r_price =  parseFloat( jQuery(e).find('[fo_tab_target="price"]').val() );
			if (temp_r_price==''||temp_r_price==null||!temp_r_price) {temp_r_price = 0}
		temp_r_price = parseFloat( temp_r_price * qty_r);
		// }
		tot_r = parseFloat( tot_r ) + parseFloat( temp_r_price );
	});
	jQuery('.fo_tool_riepilogo .fo_tab_tool_total strong').text( parseFloat(tot_r).toFixed(2) + jQuery('.fo_woo_symb').text() );

	var tot_s = 0.00;
	jQuery('.fo_column_story .fo_tab_prod.fo_tab_prod_story[fotableid="'+jQuery('input[name="table_ID"]').val()+'"]').each(function(i,e){
		var temp_s_price = 0.00;
		var qty_s = parseFloat(jQuery(e).find('[fo_tab_target="qty"]').val());
			if (qty_s==''||qty_s==null) {qty_s = 1}
		// if (jQuery(e).find('[fo_tab_target="price"]').val()!='') {
		var temp_s_price =  parseFloat( jQuery(e).find('[fo_tab_target="price"]').val() );
			if (temp_s_price==''||temp_s_price==null) {temp_s_price = 0}
		temp_s_price = parseFloat( temp_s_price * qty_s );
		// }
		tot_s = parseFloat( tot_s ) + parseFloat( temp_s_price );
	});
	jQuery('.fo_tool_story .fo_tab_tool_total strong').text( parseFloat(tot_s).toFixed(2) + jQuery('.fo_woo_symb').text() );

	var tot_p = 0.00;
	jQuery('.fo_pay_column .fo_tab_prod').each(function(i,e){
		var temp_p_price = 0.00;
		var qty_p = parseFloat(jQuery(e).find('[fo_tab_target="qty"]').val());
			if (qty_p==''||qty_p==null) {qty_p = 1}
		// if (jQuery(e).find('[fo_tab_target="price"]').val()!='') {
		var temp_p_price =  parseFloat( jQuery(e).find('[fo_tab_target="price"]').val() );
			if (temp_p_price==''||temp_p_price==null) {temp_p_price = 0}
			temp_p_price = parseFloat( temp_p_price * qty_p );
		// }
		tot_p = parseFloat( tot_p ) + parseFloat( temp_p_price );
	});
	jQuery('.fo_pay_total').text( parseFloat(tot_p).toFixed(2) + jQuery('.fo_woo_symb').text() );
}


function siqo_tab_add_product_to_order(){
	var copy = jQuery('.fo_column_products .fo_tab_prod[foprodid="'+jQuery('.fo_actual_prod').text()+'"]').clone();

	copy.attr('draggable','false');
	copy.attr('ontouchmove','');
	copy.attr('ondragstart','');
	copy.attr('ontouchcancel','');
	copy.attr('ontouchend','');

	if ( copy.attr('fo_type') == 'new' ) {
		var index = jQuery('.fo_tab_prod_index').text();
		var index_story = jQuery('.fo_tab_prod_index_story').text();
	// copy.find('input').attr('name', '['+index+']'+copy.find('input').attr('name') );
		copy.find('input').each(function(i,e){
			jQuery(e).attr('name', '['+index+']'+jQuery(e).attr('name') );
		});
		copy.attr('fo_index', index);
		copy.attr('fo_index_story', index_story);
		copy.attr('fo_type','modify');
		copy.removeClass('fo_tab_prod_selected');
		/* Classe di selezione già prima dell'inserimento: niente flash
		   dello stile base e nessuna transizione da attendere. */
		copy.addClass('fo_tab_prod_modify');
		copy.find('.fo_tab_prod_remove').each(function () {
			this.style.display = '';
		});
		copy.find('.fo_tab_prod_remove').attr('onclick','siqo_tab_prod_remove(this);');
		jQuery('.fo_column_riepilogo').append(copy.first());

		jQuery('.fo_tab_prod_index').text( parseInt(index) + 1 );
		jQuery('.fo_tab_prod_index_story').text( parseInt(index_story) + 1 );

		/*
		 * Prima qui si faceva `.click()` sulla riga appena aggiunta: scatenava
		 * una SECONDA esecuzione completa di SIQO_filter_tab_variant (tutte le
		 * card, tutti i pannelli, tutti i radio) per ogni prodotto aggiunto.
		 * La riga è un clone della card già configurata, quindi basta spostare
		 * lo stato sulla nuova riga senza ripetere tutto il lavoro.
		 */
		var $added = jQuery('.fo_column_riepilogo .fo_tab_prod[foprodid="'+jQuery('.fo_actual_prod').text()+'"]').last();
		if ( $added.length ) {
			jQuery('.fo_tab_prod_selected, .fo_tab_prod_modify')
				.removeClass('fo_tab_prod_selected fo_tab_prod_modify');
			$added.addClass('fo_tab_prod_modify');
			jQuery('.fo_actual_prod').text( $added.attr('foprodid') );
			jQuery('.fo_actual_index').text( $added.attr('fo_index') );
			jQuery('.fo_actual_index_story').text( $added.attr('fo_index_story') );
		}
		// fo_ajax_riepilogo_height();
		// fo_tab_hystory_space('.fo_column_riepilogo','.fo_column_story','.fo_column_products');
	}
}


function siqo_tab_prod_remove( input ){
	jQuery('.FO_flash_tab_header').removeClass('fo_tab_prod_modify');
	jQuery('.FO_flash_tab_footer').removeClass('fo_tab_prod_modify');

	jQuery('.fo_tab_col_2, .fo_tab_col_3').removeClass('FO_story_background');
	jQuery('.fo_tab_col_2, .fo_tab_col_3').removeClass('FO_new_background');

	jQuery(input).parent().remove();
	SIQO_calc_totals();
}

function siqo_tab_parse_price( input ){
	var prod = jQuery('.fo_tab_prod[foprodid="'+jQuery('.fo_actual_prod').text()+'"][fo_index="'+jQuery('.fo_actual_index').text()+'"][fo_index_story="'+jQuery('.fo_actual_index_story').text()+'"]');
	var DisplayValue = jQuery(input).text();
	if (DisplayValue==''||DisplayValue==null) { DisplayValue='0' }
	if ( jQuery(input).attr('fo_modificable') == 'true' ) {
		prod.find('input[fo_tab_target="price"]').val(DisplayValue);
		if ( jQuery(input).text() == '' ) {
			prod.find('input[fo_tab_target="price"]').val(jQuery('.fo_tab_reset_price').attr('fovalue'));
		}
		if ( prod.attr('fo_special') == 'Sconto' ) {
			prod.find('input[fo_tab_target="id"]').val(DisplayValue);
		}
		if ( prod.attr('fo_special') == 'Special' ) {
			prod.find('input[fo_tab_target="id"]').val(DisplayValue);
		}
		/*
		 * Il prezzo è cambiato: va ricalcolato subito il totale del pannello.
		 * Il riepilogo riga per riga lo aggiorna `scheduleCartRefresh()` in
		 * siqo-operator.js (label quantità × prezzo).
		 */
		if ( typeof SIQO_calc_totals === 'function' ) {
			SIQO_calc_totals();
		}
	}
}

function siqo_tab_parse_qty( input ){
	var prod = jQuery('.fo_tab_prod[foprodid="'+jQuery('.fo_actual_prod').text()+'"][fo_index="'+jQuery('.fo_actual_index').text()+'"][fo_index_story="'+jQuery('.fo_actual_index_story').text()+'"]');
	if ( jQuery(prod).attr('fo_modificable') == 'true' ) {
		if ( prod.attr('fo_special') == 'Special' ||  prod.attr('fo_special') == 'Sconto' ) {
			prod.find('input[fo_tab_target="qty"]').val(jQuery(input).val());
		} else{
			prod.find('input[fo_tab_target="id"]').val(jQuery(input).val());
			prod.find('input[fo_tab_target="qty"]').val(jQuery(input).val().trim());
		}
	}
	SIQO_calc_totals();
}

/*
 * Note e modifiche.
 *
 * Prima gli articoli flash (Special/Bar/Bevande) venivano SALTATI di proposito
 * (`fo_special == 'Special'`): il testo scritto dall'operatore non finiva mai
 * nell'input nascosto, quindi non arrivava né nel riepilogo né in comanda.
 * Adesso si scrive ogni volta che la riga ha davvero quel campo: la presenza
 * dell'input è l'unica condizione che conta, non il tipo di articolo.
 */
function siqo_tab_parse_note( input ){
	var prod = jQuery('.fo_tab_prod[foprodid="'+jQuery('.fo_actual_prod').text()+'"][fo_index="'+jQuery('.fo_actual_index').text()+'"][fo_index_story="'+jQuery('.fo_actual_index_story').text()+'"]');
	if ( jQuery(prod).attr('fo_modificable') != 'true' ) { return; }

	var $target = prod.find('input[fo_tab_target="note"]');
	if ( $target.length ) {
		$target.val( jQuery(input).val() );
	}
}

function siqo_tab_parse_item_note( input ){
	var prod = jQuery('.fo_tab_prod[foprodid="'+jQuery('.fo_actual_prod').text()+'"][fo_index="'+jQuery('.fo_actual_index').text()+'"][fo_index_story="'+jQuery('.fo_actual_index_story').text()+'"]');
	if ( jQuery(prod).attr('fo_modificable') != 'true' ) { return; }

	var $target = prod.find('input[fo_tab_target="item_note"]');
	if ( $target.length ) {
		$target.val( jQuery(input).val() );
	}
}

/*
 * Temperatura: selezione singola, ma DESELEZIONABILE.
 *
 * Il markup usa un `<input type="radio">`, che il browser non permette di
 * togliere cliccandolo di nuovo. L'operatore restava quindi legato alla
 * temperatura scelta e doveva chiudere e riaprire l'ordine. Qui il secondo
 * click sulla stessa temperatura la azzera (e svuota il campo nascosto).
 */
function siqo_tab_parse_temp( input ){
	var prod = jQuery('.fo_tab_prod[foprodid="'+jQuery('.fo_actual_prod').text()+'"][fo_index="'+jQuery('.fo_actual_index').text()+'"][fo_index_story="'+jQuery('.fo_actual_index_story').text()+'"]');
	if ( jQuery(prod).attr('fo_modificable') != 'true' ) { return; }
	if ( prod.attr('fo_special') == 'Special' || prod.attr('fo_special') == 'Sconto' ) { return; }

	var $input = jQuery(input);
	var $btn = $input.closest('.fo_button_thin');
	var slug = String( $input.val() );

	/*
	 * Il click sul radio lo spunta PRIMA che parta l'onclick: quindi
	 * `is-selected` da solo non dice se era già scelta. Lo stato vero si tiene
	 * in un data-attribute, aggiornato solo qui.
	 */
	var eraSelezionata = String( $btn.attr('data-siqo-temp-on') || '' ) === '1';

	if ( eraSelezionata ) {
		/* Secondo click sulla stessa temperatura: la toglie. */
		$btn.removeClass('is-selected').attr('data-siqo-temp-on', '0');
		$input.prop('checked', false);
		prod.find('input[fo_tab_target="Temperature"]').val('');
		return;
	}

	$btn.addClass('is-selected').attr('data-siqo-temp-on', '1')
		.siblings('.fo_button_thin')
		.removeClass('is-selected')
		.attr('data-siqo-temp-on', '0')
		.find('input')
		.prop('checked', false);

	$input.prop('checked', true);
	prod.find('input[fo_tab_target="Temperature"]').val( slug );
}

/*
 * Nome personalizzato di un articolo flash.
 *
 * Gli articoli del tastierino (Special, Bar, Bevande…) nascono con il nome del
 * tasto. L'operatore può rinominarli (es. "Bar" → "Caffè corretto"): qui si
 * aggiorna il nome visibile nella riga e il campo che il server usa per la fee.
 */
function siqo_tab_parse_generic_name( input ){
	var prod = jQuery('.fo_tab_prod[foprodid="'+jQuery('.fo_actual_prod').text()+'"][fo_index="'+jQuery('.fo_actual_index').text()+'"][fo_index_story="'+jQuery('.fo_actual_index_story').text()+'"]');
	if ( jQuery(prod).attr('fo_modificable') != 'true' ) { return; }

	var nome = String( jQuery(input).val() || '' ).trim();

	prod.find('[fo_tab_target="generic_name"]').val( nome );

	/*
	 * Il nome che il server usa per la fee è la CHIAVE del campo
	 * `[indice][prod_generic][NOME]`. Rinominando bisogna aggiornare anche
	 * quella, altrimenti in cucina continua ad arrivare il nome del tasto.
	 */
	var $generic = prod.find('[fo_tab_target="id"]');
	var oldName  = String( $generic.attr('name') || '' );
	var match    = oldName.match( /^(\[[^\]]*\]\[prod_generic\]\[)([^\]]*)(\])$/ );

	if ( match && nome !== '' ) {
		var nuovo = nome.replace( /[\[\]]/g, '' );
		$generic.attr( 'name', match[1] + nuovo + match[3] );
	}

	if ( nome !== '' ) {
		prod.find('.FO_prod_name_manage').text( nome );
	}
}

/*
 * Ricalcola il prezzo di una riga: prezzo base + supplementi di varianti e
 * opzioni rapide selezionate.
 *
 * Il supplemento arriva dal campo "Supplemento (€)" del termine di tassonomia
 * (term meta `siqo_price_surcharge`) e finisce nell'attributo `priceadded`
 * dell'input. Prima veniva sommato solo per le varianti; le opzioni rapide
 * venivano registrate ma non incidevano sul prezzo.
 */
function siqo_get_options_surcharge( prodId ) {
	var sum = 0;

	jQuery('.FO_flash_tab_quick_options[foprodidtarget="'+prodId+'"] input[type="checkbox"]:checked').each(function () {
		var v = parseFloat( jQuery(this).attr('priceadded') );
		if ( ! isNaN( v ) ) {
			sum += v;
		}
	});

	return sum;
}

function siqo_recalc_product_price( prod ) {
	var $price = prod.find('input[fo_tab_target="price"]');
	var prodId = prod.attr('foprodid') || jQuery('.fo_actual_prod').text();
	var base = parseFloat( $price.attr('regularPrice') );

	if ( isNaN( base ) ) {
		base = parseFloat( $price.val() ) || 0;
	}

	var extra = 0;

	prod.find('input[fo_tab_target="variante"]').each(function () {
		var v = parseFloat( jQuery(this).attr('priceadded') );
		if ( ! isNaN( v ) ) {
			extra += v;
		}
	});

	extra += siqo_get_options_surcharge( prodId );

	var finalPrice = ( base + extra ).toFixed( 2 );

	$price.val( finalPrice );
	jQuery('.fo_tab_price').text( finalPrice );
	jQuery('.fo_tab_reset_price').attr( 'fovalue', finalPrice );
}

/*
 * Opzioni rapide: selezione multipla. Lo stato finisce nell'hidden `options`
 * della card come lista di slug separati da virgola; il server lo trasforma in
 * meta dell'ordine con la stessa forma delle varianti, così compare da solo su
 * comanda e in Reparti.
 */
function siqo_tab_parse_option( input ){
	var prodId = jQuery('.fo_actual_prod').text();
	var prod = jQuery('.fo_tab_prod[foprodid="'+prodId+'"][fo_index="'+jQuery('.fo_actual_index').text()+'"][fo_index_story="'+jQuery('.fo_actual_index_story').text()+'"]');
	if ( jQuery(prod).attr('fo_modificable') != 'true' ) { return; }
	if ( prod.attr('fo_special') == 'Special' || prod.attr('fo_special') == 'Sconto' ) { return; }

	var chosen = jQuery('.FO_flash_tab_quick_options[foprodidtarget="'+prodId+'"] input[type="checkbox"]:checked')
		.map(function(){ return jQuery(this).val(); }).get();

	prod.find('input[fo_tab_target="options"]').val(chosen.join(','));

	var checked = jQuery(input).prop('checked');
	jQuery(input).closest('.fo_button_thin').toggleClass('is-selected', checked);

	/* Solo le opzioni spuntate pesano sul prezzo. */
	jQuery(input).attr(
		'priceadded',
		checked ? ( jQuery(input).closest('.fo_button_thin').attr('fo_price_to_add') || 0 ) : 0
	);

	siqo_recalc_product_price( prod );
}

function siqo_tab_parse_variant( input ){
	var prod = jQuery('.fo_tab_prod[foprodid="'+jQuery('.fo_actual_prod').text()+'"][fo_index="'+jQuery('.fo_actual_index').text()+'"][fo_index_story="'+jQuery('.fo_actual_index_story').text()+'"]');

	if ( prod.attr('fo_modificable') == 'true' ) {
	//variant --------------------------------
		prod.find('input[fo_tab_target="variante"][fovariant="'+jQuery(input).attr('fovariant')+'"]').val(jQuery(input).val());
		prod.find('input[fo_tab_target="variante"][fovariant="'+jQuery(input).attr('fovariant')+'"]').attr('priceadded',jQuery(input).parent().attr('fo_price_to_add'));
	//price ----------------------------------
		siqo_recalc_product_price( prod );
	}
}

function siqo_tab_price_default( input ){
	var price = jQuery(input).attr('fovalue');
	if (price!='') {
		jQuery('.fo_tab_price').text( parseFloat(price).toFixed(2));
		jQuery('.fo_tab_price').attr('fo_status_modify','false');
	}
}
function siqo_keyboard_price( number ){
	var price = jQuery('.fo_tab_price').text();
	var modify = jQuery('.fo_tab_price').attr('fo_status_modify');
	if (modify == 'false') {
		if (number == '.') { jQuery('.fo_tab_price').text('0.') }else{
			jQuery('.fo_tab_price').text(number);
		}
	}
	if (modify == 'true') {
		if (number == '.') {
			if (price == '') { jQuery('.fo_tab_price').text('0.'); 
			}else if (price == '0.') { jQuery('.fo_tab_price').text(price);
			}else if (price.includes(".")) {jQuery('.fo_tab_price').text(price.replace(".", "")+'.');
			} else{ jQuery('.fo_tab_price').text( price + number );}
		} else{
			jQuery('.fo_tab_price').text( price + number );
		}
	}
	jQuery('.fo_tab_price').attr('fo_status_modify','true');
	siqo_tab_parse_price( jQuery('.fo_tab_price') );
}

function siqo_tab_price_del( input ){
	var price = jQuery('.fo_tab_price').text();
	jQuery('.fo_tab_price').text( price.slice(0, -1) );
	jQuery('.fo_tab_price').attr('fo_status_modify','true');
}

function siqo_tab_price_ac( input ){
	jQuery('.fo_tab_price').text('');
	jQuery('.fo_tab_price').attr('fo_status_modify','true');
}

function siqo_keyboard_special( number, text ){
	jQuery('.fo_tab_price').attr('fo_status_modify','true');
	if ( number == 'special' ) {
		SIQO_add_special_product(text);
	} else if(number == 'sub'){

	} else if(number == '-'){
		SIQO_add_discount_product(number);
	} else if(number == '%'){
		SIQO_add_discount_product(number);
	} else {}
	// fo_actual_table
	var price = jQuery('.fo_tab_price').text();
	var modify = jQuery('.fo_tab_price').attr('fo_status_modify');
}

function SIQO_add_discount_product( number ){
	var prodSpecial = jQuery('.fo_generic_prod .fo_tab_prod_discount').clone();
	var index = jQuery('.fo_tab_prod_index').text();
	var index_story = jQuery('.fo_tab_prod_index_story').text();
	var tab_price = jQuery('.fo_tab_price').text();
	if (tab_price=='') {tab_price='0';}
	if (parseFloat(tab_price) <= 0) {
		return false;
	}
	prodSpecial.find('input').each(function(i,e){
		jQuery(e).attr('name', '['+index+']'+jQuery(e).attr('name')+'[Sconto'+index+']' );
	});
	prodSpecial.attr('foprodid', 'Sconto'+index );
	prodSpecial.attr('fo_index', index);
	prodSpecial.attr('fo_index_story', index_story);
	prodSpecial.attr('foprodtot', tab_price);

	prodSpecial.removeClass('fo_tab_prod_selected');

	prodSpecial.find('[fo_tab_target="id"]').val(tab_price);

	prodSpecial.find('[fo_tab_target="price"]').val(tab_price);
	prodSpecial.find('[fo_tab_target="price"]').attr('regularPrice',tab_price);

	if (number == '-') {
		prodSpecial.find('.fo_tab_prod_price').text('- '+parseFloat(tab_price).toFixed(2)+' '+jQuery('.fo_woo_symb').text());
	} else if (number == '%') {
		prodSpecial.find('.fo_tab_prod_price').text(tab_price+' %');
	} else{
		prodSpecial.find('.fo_tab_prod_price').text(tab_price);
	}
	

	prodSpecial.find('.fo_tab_prod_remove').show();
	prodSpecial.find('.fo_tab_prod_remove').attr('onclick','siqo_tab_prod_remove(this);');
	jQuery('.fo_column_riepilogo').append(prodSpecial);

jQuery('.fo_column_riepilogo .fo_tab_prod_special[foprodid="Special'+index+'"]').click();

	jQuery('.fo_tab_prod_index').text( parseInt(index) + 1 );
	jQuery('.fo_tab_prod_index_story').text( parseInt(index_story) + 1 );

	fo_tab_hystory_space('.fo_column_riepilogo','.fo_column_story','.fo_column_products');
}



function SIQO_add_special_product( text ){
	var prodSpecial = jQuery('.fo_generic_prod .fo_tab_prod_special').clone();
	var index = jQuery('.fo_tab_prod_index').text();
	var index_story = jQuery('.fo_tab_prod_index_story').text();
	var tab_price = jQuery('.fo_tab_price').text();
	if (tab_price==''||tab_price==null) {tab_price='0';}

	/*
	 * Il campo che il server legge come prodotto generico è
	 * `[indice][prod_generic][NOME] = PREZZO`. Prima qui si generava
	 * `[indice][prod_generic][NOME+indice]`, così la fee finiva in cucina con il
	 * nome "Bar4" e la quantità/il prezzo associati al nome sbagliato: gli
	 * articoli flash (Special, Bar, Bevande) non arrivavano corretti.
	 */
	prodSpecial.find('[fo_tab_target="id"]').attr('name', '[' + index + '][prod_generic][' + text + ']');

	prodSpecial.find('input').not('[fo_tab_target="id"]').each(function(i,e){
		jQuery(e).attr('name', '[' + index + ']' + jQuery(e).attr('name') + '[' + text + index + ']' );
	});

	prodSpecial.attr('foprodid', text+index );
	prodSpecial.attr('fo_index', index);
	prodSpecial.attr('fo_index_story', index_story);
	prodSpecial.attr('foprodtot', tab_price);

	prodSpecial.removeClass('fo_tab_prod_selected');

	prodSpecial.find('[fo_tab_target="price"]').val(tab_price);
	/* Il valore del campo generico è il PREZZO: è quello che il server usa come totale. */
	prodSpecial.find('[fo_tab_target="id"]').val(tab_price);

	prodSpecial.find('[fo_tab_target="price"]').attr('regularPrice',tab_price);
	prodSpecial.find('.FO_prod_name_manage').text(text);

	prodSpecial.find('.fo_tab_prod_remove').show();
	prodSpecial.find('.fo_tab_prod_remove').attr('onclick','siqo_tab_prod_remove(this);');
	jQuery('.fo_column_riepilogo').append(prodSpecial);

jQuery('.fo_column_riepilogo .fo_tab_prod_special[foprodid="'+text+index+'"]').click();

	jQuery('.fo_tab_prod_index').text( parseInt(index) + 1 );
	jQuery('.fo_tab_prod_index_story').text( parseInt(index_story) + 1 );

	fo_tab_hystory_space('.fo_column_riepilogo','.fo_column_story','.fo_column_products');
}
















/**
 * Apre il pannello ordine in modalità delivery/asporto, senza tavolo.
 */
function SIQO_delivery_order_open() {
	var fake = jQuery( '<div></div>' ).attr({
		fotable: 'Delivery',
		fo_tableid: '0',
		fotable_status: '1',
		'data-session-active': '0',
		'data-table-name': 'Delivery'
	});
	jQuery( 'body' ).append( fake );

	SIQO_tab_Card_show( fake[0] );
	fake.remove();

	window.siqoOrderMode = 'delivery';
	jQuery( '.FO_flash_tab_order_container' ).addClass( 'siqo-delivery-mode' );
	jQuery( '[data-siqo-delivery-bar]' ).removeAttr( 'hidden' );
	jQuery( '.fo_tab_table_name' ).text( 'Delivery' );

	/* Il carrello della modalità delivery parte vuoto. */
	jQuery( '.fo_column_riepilogo .fo_tab_prod' ).remove();
	jQuery( '.fo_tab_prod_index' ).text( 1 );
	jQuery( '.fo_tab_prod_ghost_draft_index' ).text( 1 );
	jQuery( '.fo_list_final_order' ).empty();
	if ( typeof SIQO_calc_totals === 'function' ) {
		SIQO_calc_totals();
	}
}

function SIQO_tab_Card_show( target ){
	window.siqoOrderMode = 'table';
	jQuery('.FO_flash_tab_order_container').removeClass('siqo-delivery-mode');
	jQuery('[data-siqo-delivery-bar]').attr('hidden', 'hidden');
	jQuery('.fo_tab_show').show();
	SIQO_capture_theme_chrome();
	SIQO_toggle_header_footer();
	SIQO_set_theme_chrome( false );

	/*
	 * Tavolo unito: si apre sempre il tavolo principale.
	 * Cosi' l'operatore puo' cliccare uno qualunque dei due tavoli e vede
	 * lo stesso conto condiviso, senza dover capire quale sia il primario.
	 */
	var mergedFromId = 0;
	var mergedInto   = parseInt( jQuery(target).attr('data-merged-into') || 0, 10 );
	if ( mergedInto ) {
		var $mergedPrimary = jQuery('.fo_table_cell[fo_tableid="' + mergedInto + '"]' ).first();
		if ( $mergedPrimary.length ) {
			mergedFromId = String( jQuery(target).attr('fo_tableid') || '' );
			target = $mergedPrimary[0];
		}
	}

	jQuery('.fo_story').hide();
	jQuery('.fo_story').removeClass('fo_tab_prod_story');

	/*
	 * Lo storico è PER TAVOLO.
	 *
	 * `.fo_story` contiene le sezioni di tutti i tavoli: titolo "STORIA" ed
	 * elenco ordini. Mostrarle tutte rendeva lo storico globale: aprendo il
	 * tavolo 2 si vedevano anche gli ordini del 1, del 3 e del 4.
	 *
	 * OTTIMIZZAZIONE: prima si iterava su TUTTI i `.fo_story` e le righe
	 * d'ordine a ogni click (77+43 nodi, con relativi show/hide = reflow).
	 * Ora si tocca solo il tavolo che si sta lasciando e quello che si apre:
	 * il costo non dipende più dal numero di tavoli/storico.
	 */
	var tavoloScelto = String( jQuery(target).attr('fo_tableid') );
	var tavoloPrecedente = String( jQuery('.fo_actual_table').text() || '' );

	if ( ! tavoloPrecedente ) {
		/*
		 * Prima apertura del pannello: qui serve l'unico giro completo, perché
		 * tutti gli altri storici sono ancora visibili. Succede una volta sola.
		 */
		jQuery('.fo_story, .fo_order_table_story').each(function () {
			if ( String( jQuery(this).attr('fotableid') || '' ) === tavoloScelto ) {
				jQuery(this).show().addClass('fo_tab_prod_story');
			} else {
				jQuery(this).hide().removeClass('fo_tab_prod_story');
			}
		});
	} else {
		/* Cambio tavolo: si toccano solo il precedente e il nuovo. */
		if ( tavoloPrecedente !== tavoloScelto ) {
			jQuery('.fo_story[fotableid="' + tavoloPrecedente + '"], .fo_order_table_story[fotableid="' + tavoloPrecedente + '"]')
				.hide()
				.removeClass('fo_tab_prod_story');
		}
		jQuery('.fo_story[fotableid="' + tavoloScelto + '"], .fo_order_table_story[fotableid="' + tavoloScelto + '"]')
			.show()
			.addClass('fo_tab_prod_story');
	}

	/*
	 * Tavolo libero: lo storico non deve comparire.
	 * Le righe restano nel DOM per gli altri tavoli, ma qui vengono nascoste
	 * e la colonna mostra un messaggio neutro.
	 */
	if ( '0' === String( jQuery(target).attr('fotable_status') ) ) {
		jQuery('.fo_story[fotableid="' + tavoloScelto + '"], .fo_order_table_story[fotableid="' + tavoloScelto + '"]').hide();
		jQuery('.fo_column_story').addClass('is-free-table');
	} else {
		jQuery('.fo_column_story').removeClass('is-free-table');
	}

	jQuery('input[name="table_name_cpt"]').val( jQuery(target).attr('fotable') );
	jQuery('input[name="table_ID"]').val( jQuery(target).attr('fo_tableid') );

	jQuery('input[name="table_start_time"]').val( jQuery(target).attr('table_start_time') );
	jQuery('input[name="table_last_update"]').val( jQuery(target).attr('table_last_update') );
	jQuery('input[name="table_orders"]').val( jQuery(target).attr('table_orders') );
	jQuery('input[name="table_info"]').val( jQuery(target).attr('table_info') );
	jQuery('input[name="table_receipt"]').val( jQuery(target).attr('table_receipt') );
	jQuery('input[name="table_other"]').val( jQuery(target).attr('table_other') );
	jQuery('input[name="table_totals"]').val( jQuery(target).attr('table_totals') );
	jQuery('input[name="table_table_tableid"]').val( jQuery(target).attr('table_table_tableid') );

	jQuery('.fo_actual_table').text( jQuery(target).attr('fo_tableid') );
	// if (true) {}fo_order_table_story 
	jQuery('.fo_pay_table_button').attr('fotableid', jQuery(target).attr('fo_tableid') );
	jQuery('.fo_session_button').attr('fotableid', jQuery(target).attr('fo_tableid') );

	jQuery('.fo_tab_table_name').text( jQuery(target).attr('fotable') );

	var $mergedBanner = jQuery('[data-siqo-merged-banner]');
	if ( mergedFromId ) {
		var mergedFromName = jQuery('.fo_table_cell[fo_tableid="' + mergedFromId + '"]').attr('data-table-name') || '';
		var primaryName    = jQuery(target).attr('fotable') || '';
		$mergedBanner
			.text( mergedFromName + ' è unito a ' + primaryName + ': stai gestendo il conto condiviso di ' + primaryName + '.' )
			.removeAttr('hidden');
	} else {
		$mergedBanner.attr('hidden', 'hidden').text('');
	}
	/*
	 * NON copiare lo stile della card sul nome tavolo del footer.
	 *
	 * La card in mappa porta position/top/left/width/height inline. Copiandoli
	 * su .fo_table_name il blocco diventava 110x110 dentro il footer, che
	 * cresceva a 135px: la barra "AVVIA ORDINE" mangiava lo spazio del
	 * tastierino numerico, che finiva fuori schermo.
	 *
	 * Del colore di stato abbiamo bisogno: lo applichiamo solo come colore di
	 * sfondo del pallino, non come geometria.
	 */
	var statoCard = jQuery(target).attr('fotable_status');
	var nomeTavolo = jQuery('.fo_tab_table_name').parent();
	nomeTavolo.removeAttr( 'style' );
	nomeTavolo.attr( 'data-stato', statoCard );

	/*
	 * I tre comandi restano sempre visibili: LIBERA e PAGA diventano
	 * inattivi quando il tavolo è libero, così la barra non cambia forma
	 * (prima sparivano e restava solo AVVIA ORDINE).
	 */
	var sessioneAttiva = String( jQuery(target).attr('data-session-active') || '0' ) === '1';
	SIQO_tab_update_footer_buttons( statoCard, sessioneAttiva );

	SIQO_calc_totals();
}

/**
 * Aggiorna stato dei comandi LIBERA / PAGA / APRI nel footer del pannello.
 */
function SIQO_tab_update_footer_buttons( status, sessionActive ){
	var occupato = String( status ) !== '0' && String( status ) !== '';

	jQuery('.fo_clear_table_button').toggleClass('is-inactive', ! occupato).attr('aria-disabled', occupato ? 'false' : 'true');
	jQuery('.fo_pay_table_button').toggleClass('is-inactive', ! occupato).attr('aria-disabled', occupato ? 'false' : 'true');

	var $session = jQuery('.fo_session_button');
	if ( ! $session.length ) {
		return;
	}
	var footer = jQuery('.FO_flash_tab_footer');
	var labelOpen = footer.attr('data-label-open') || 'APRI';
	var labelClose = footer.attr('data-label-close') || 'CHIUDI';

	$session.attr('data-active', sessionActive ? '1' : '0');
	$session.attr('aria-pressed', sessionActive ? 'true' : 'false');
	$session.toggleClass('is-open-session', sessionActive);
	$session.find('.fo_session_button_label').text(sessionActive ? labelClose : labelOpen);
}

/**
 * Apre il drawer con le operazioni del tavolo.
 *
 * @param {Element} button Pulsante premuto.
 */
function SIQO_table_ops_open( button ) {
	var tableId = jQuery( 'input[name="table_ID"]' ).val() || jQuery( button ).attr( 'fotableid' ) || '';
	var $drawer = jQuery( '[data-siqo-table-ops]' );
	if ( ! $drawer.length || ! tableId ) {
		return;
	}

	var $card = jQuery( '.fo_table_cell[fo_tableid="' + tableId + '"]' );
	var tableName = jQuery( '.fo_tab_table_name' ).text() || $card.attr( 'data-table-name' ) || '';
	var statusLabel = $card.attr( 'data-table-status-label' ) || $card.find( '.fo_status_string' ).text() || '';
	var sessionActive = String( jQuery( '.fo_session_button' ).attr( 'data-active' ) ) === '1';

	$drawer.find( '[data-siqo-ops-title]' ).text( tableName || 'Tavolo' );
	$drawer.find( '[data-siqo-ops-meta]' ).text( statusLabel );
	$drawer.find( '[data-siqo-ops-status-label]' ).text( statusLabel || '—' );
	$drawer.find( '[data-siqo-ops-session-label]' ).text( sessionActive ? 'Ordini QR aperti' : 'Ordini QR chiusi' );

	var siqoSeats = parseInt( $card.attr( 'data-plan-seats' ), 10 ) || 0;
	$drawer.find( '[data-siqo-ops-seats]' )
		.attr( 'data-table-id', tableId )
		.attr( 'data-seats', siqoSeats )
		.find( '[data-siqo-ops-seats-value]' ).text( siqoSeats );

	/* Non puoi unire un tavolo a se stesso. */
	$drawer.find( '[data-siqo-merge-target] option' ).each(function () {
		if ( String( this.value ) === String( tableId ) ) {
			jQuery( this ).remove();
		}
	});
	var $mergeSelect = $drawer.find( '[data-siqo-merge-target]' );
	if ( $mergeSelect.length && ! $mergeSelect.find( 'option' ).length ) {
		$mergeSelect.closest( '.siqo-ops-section' ).find( '.siqo-ops-empty' ).remove();
		$mergeSelect.closest( '.siqo-table-move' ).replaceWith( '<p class="siqo-ops-empty">Nessun altro tavolo occupato da unire.</p>' );
	}

	/* Separa tavoli: visibile solo se il tavolo e' unito o e' il principale. */
	var $unmergeSection = $drawer.find( '[data-siqo-ops-unmerge]' );
	var mergedIntoId    = parseInt( $card.attr( 'data-merged-into' ) || 0, 10 );
	var $childCards     = jQuery( '.fo_table_cell[data-merged-into="' + tableId + '"]' );
	if ( mergedIntoId ) {
		var primaryName = jQuery( '.fo_table_cell[fo_tableid="' + mergedIntoId + '"]' ).attr( 'data-table-name' ) || ( 'Tavolo ' + mergedIntoId );
		$unmergeSection.find( '[data-siqo-ops-unmerge-text]' ).text( 'Questo tavolo è unito a ' + primaryName + '. Separando, questo tavolo torna libero; gli ordini restano su ' + primaryName + '.' );
		$unmergeSection.removeAttr( 'hidden' );
	} else if ( $childCards.length ) {
		var childNames = [];
		$childCards.each(function () {
			childNames.push( jQuery(this).attr( 'data-table-name' ) || '' );
		});
		$unmergeSection.find( '[data-siqo-ops-unmerge-text]' ).text( 'Questo tavolo è unito a ' + childNames.join( ', ' ) + '. Separando, tornano liberi; gli ordini restano su questo tavolo.' );
		$unmergeSection.removeAttr( 'hidden' );
	} else {
		$unmergeSection.attr( 'hidden', 'hidden' );
		$unmergeSection.find( '[data-siqo-ops-unmerge-status]' ).text( '' );
	}

	/* Storico: righe già presenti nel pannello, senza nuove chiamate. */
	var $history = $drawer.find( '[data-siqo-ops-history]' ).empty();
	var rows = 0;
	var historyTotal = 0;
	var tableStatus = String( $card.attr( 'fotable_status' ) || '0' );
	if ( '0' === tableStatus ) {
		$history.append( '<p class="siqo-ops-empty">Tavolo libero: nessuno storico da mostrare.</p>' );
	} else {
	jQuery( '.fo_order_table_story[fotableid="' + tableId + '"]' ).each(function () {
		var orderId = jQuery(this).attr( 'fo_order_id' );
		if ( ! orderId ) {
			return;
		}
		rows++;
		var total = parseFloat( jQuery(this).attr( 'fo_order_total' ) ) || 0;
		historyTotal += total;
		var text  = jQuery.trim( jQuery(this).text() ) || ( 'Ordine #' + orderId );
		var orderItems = siqo_ops_order_items( tableId, orderId );
		var $block = jQuery( '<div class="siqo-ops-history-block"></div>' );
		var $button = jQuery( '<button type="button" class="siqo-ops-history-row" aria-expanded="false"></button>' );
		$button.attr( 'data-siqo-ops-order', orderId );
		$button.append( jQuery( '<span class="siqo-ops-history-id"></span>' ).text( '#' + orderId ) );
		$button.append( jQuery( '<span class="siqo-ops-history-meta"></span>' ).text( text.replace( /#\d+/g, '' ).trim() ) );
		$button.append( jQuery( '<strong class="siqo-ops-history-total"></strong>' ).text( siqo_pay_money( total ) ) );
		$button.append( '<span class="siqo-ops-history-caret dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>' );

		var $items = jQuery( '<div class="siqo-ops-history-items" hidden></div>' );
		if ( orderItems.length ) {
			orderItems.forEach(function ( item ) {
				var $line = jQuery( '<div class="siqo-ops-history-item"></div>' );
				$line.append( jQuery( '<span></span>' ).text( item.name + ' ×' + item.qty ) );
				$line.append( jQuery( '<strong></strong>' ).text( siqo_pay_money( item.total ) ) );
				$items.append( $line );
			});
		} else {
			$items.append( '<p class="siqo-ops-empty">Dettaglio prodotti non disponibile.</p>' );
		}

		$block.append( $button ).append( $items );
		$history.append( $block );
	});
	if ( '0' !== tableStatus && ! rows ) {
		$history.append( '<p class="siqo-ops-empty">Nessun ordine registrato per questo tavolo.</p>' );
	} else if ( '0' !== tableStatus ) {
		var metaParts = [];
		if ( statusLabel ) {
			metaParts.push( statusLabel );
		}
		metaParts.push( rows + ( 1 === rows ? ' ordine' : ' ordini' ) );
		metaParts.push( siqo_pay_money( historyTotal ) );
		$drawer.find( '[data-siqo-ops-meta]' ).text( metaParts.join( ' · ' ) );
	}
	}

	siqo_ops_cover_load( tableId, tableStatus );

	$drawer.removeAttr( 'hidden' ).addClass( 'is-open' );
	jQuery( 'body' ).addClass( 'siqo-ops-open' );
	jQuery( '.fo_session_button' ).attr( 'fotableid', tableId );
	jQuery( '.fo_clear_table_button' ).attr( 'fotableid', tableId );
	setTimeout(function () {
		$drawer.find( '.siqo-table-ops-close' ).trigger( 'focus' );
	}, 30 );
}

function SIQO_table_ops_close() {
	var $drawer = jQuery( '[data-siqo-table-ops]' );
	$drawer.removeClass( 'is-open' ).attr( 'hidden', 'hidden' );
	jQuery( 'body' ).removeClass( 'siqo-ops-open' );
}

/**
 * Carica il controllo coperti nel drawer Operazioni.
 *
 * @param {string} tableId ID tavolo.
 * @param {string} tableStatus Stato della card (0 = libero).
 */
function siqo_ops_cover_load( tableId, tableStatus ) {
	var $section = jQuery( '[data-siqo-table-ops] [data-siqo-ops-cover]' );
	if ( ! $section.length ) {
		return;
	}
	if ( '0' === String( tableStatus ) ) {
		$section.attr( 'hidden', 'hidden' );
		return;
	}
	$section.removeAttr( 'hidden' );
	siqo_pay_request( 'siqo_pay_state', { table_id: tableId }, function ( data ) {
		if ( data && data.state ) {
			siqo_ops_cover_render( data.state );
		}
	});
}

/**
 * Disegna sedie, prezzo e stato del coperto nel drawer.
 */
function siqo_ops_cover_render( state ) {
	var $section = jQuery( '[data-siqo-table-ops] [data-siqo-ops-cover]' );
	if ( ! $section.length || ! state ) {
		return;
	}
	var cover  = state.cover || {};
	var covers = parseInt( cover.covers, 10 ) || 0;
	var price  = Number( cover.price ) || 0;
	var total  = Number( cover.total ) || 0;
	var seats  = parseInt( state.seats, 10 ) || 0;

	$section.data( 'coverState', state );
	$section.find( '[data-siqo-ops-cover-covers]' ).val( covers );
	$section.find( '[data-siqo-ops-cover-price]' ).val( price > 0 ? siqo_pay_money( price ).replace( /\s*€\s*/, '' ) : '' );

	var $seats  = $section.find( '[data-siqo-ops-cover-seats]' );
	var $manual = $section.find( '[data-siqo-ops-cover-manual]' );
	if ( seats > 0 ) {
		$manual.attr( 'hidden', 'hidden' );
		$seats.removeAttr( 'hidden' ).empty();
		for ( var i = 1; i <= seats; i++ ) {
			jQuery( '<button type="button" class="siqo-ops-cover-seat"></button>' )
				.attr( 'data-siqo-ops-cover-seat', i )
				.attr( 'aria-label', i + ( i === 1 ? ' posto' : ' posti' ) )
				.text( i )
				.appendTo( $seats );
		}
	} else {
		$seats.attr( 'hidden', 'hidden' ).empty();
		$manual.removeAttr( 'hidden' ).find( '[data-siqo-ops-cover-manual-input]' ).val( covers > 0 ? covers : '' );
	}

	$seats.find( '[data-siqo-ops-cover-seat]' ).each(function () {
		jQuery(this).toggleClass( 'is-selected', parseInt( jQuery(this).attr( 'data-siqo-ops-cover-seat' ), 10 ) <= covers );
	});

	$section.attr( 'data-cover-applied', covers > 0 && total > 0 ? '1' : '0' );
	siqo_ops_cover_preview();
}

/**
 * Anteprima e testo del pulsante Applica nel drawer.
 */
function siqo_ops_cover_preview() {
	var $section = jQuery( '[data-siqo-table-ops] [data-siqo-ops-cover]' );
	var $manual  = $section.find( '[data-siqo-ops-cover-manual]' );
	var covers   = parseInt( $section.find( '[data-siqo-ops-cover-covers]' ).val(), 10 ) || 0;

	if ( ! $manual.attr( 'hidden' ) ) {
		covers = parseInt( $manual.find( '[data-siqo-ops-cover-manual-input]' ).val(), 10 ) || 0;
		$section.find( '[data-siqo-ops-cover-covers]' ).val( covers );
	}

	var price   = siqo_pay_parse_money( $section.find( '[data-siqo-ops-cover-price]' ).val() );
	var applied = '1' === String( $section.attr( 'data-cover-applied' ) || '0' );
	var $apply  = $section.find( '[data-siqo-ops-cover-apply]' );

	if ( covers > 0 && price > 0 ) {
		$apply.text( 'Applica ' + siqo_pay_money( covers * price ) );
	} else if ( 0 === covers && applied ) {
		$apply.text( 'Rimuovi' );
	} else {
		$apply.text( 'Applica' );
	}

	var status = '';
	if ( covers > 0 ) {
		status = covers + ( 1 === covers ? ' coperto' : ' coperti' );
		var total = covers * price;
		if ( total > 0 ) {
			status += ' · ' + siqo_pay_money( total );
		}
	} else {
		status = 'Nessun coperto applicato';
	}
	$section.find( '[data-siqo-ops-cover-status]' ).text( status );
}

/**
 * Salva i coperti dal drawer Operazioni.
 */
function siqo_ops_cover_apply() {
	var $section = jQuery( '[data-siqo-table-ops] [data-siqo-ops-cover]' );
	var state    = $section.data( 'coverState' ) || {};
	var $manual  = $section.find( '[data-siqo-ops-cover-manual]' );
	var covers   = parseInt( $section.find( '[data-siqo-ops-cover-covers]' ).val(), 10 ) || 0;
	var price    = siqo_pay_parse_money( $section.find( '[data-siqo-ops-cover-price]' ).val() );

	if ( ! $manual.attr( 'hidden' ) ) {
		covers = parseInt( $manual.find( '[data-siqo-ops-cover-manual-input]' ).val(), 10 ) || 0;
	}
	if ( covers > 0 && price <= 0 ) {
		SIQO_alert( '', 'Inserisci il prezzo del coperto.' );
		return;
	}

	var tableId = state.table_id || jQuery( 'input[name="table_ID"]' ).val() || '';
	siqo_pay_request( 'siqo_table_cover', { table_id: tableId, covers: covers, price: price }, function ( data ) {
		if ( data && data.state ) {
			siqo_ops_cover_render( data.state );
			siqo_pay_apply_state( data.state );
		}
	});
}

/**
 * Ridisegna sedie e stepper di una card dopo il salvataggio.
 */
function siqo_table_seats_apply( tableId, seats ) {
	var $card = jQuery( '.fo_table_cell[fo_tableid="' + tableId + '"]' );
	if ( ! $card.length ) {
		return;
	}
	seats = parseInt( seats, 10 ) || 0;
	var $row     = $card.find( '.fo_table_seats_row' );
	var filled   = $row.find( '.fo_table_seats i.is-filled' ).length;

	$card.attr( 'data-plan-seats', seats );

	var $dots = $row.find( '.fo_table_seats' );
	if ( seats <= 0 ) {
		$dots.remove();
		return;
	}
	if ( ! $dots.length ) {
		$dots = jQuery( '<span class="fo_table_seats"></span>' );
		$row.prepend( $dots );
	}
	filled = Math.min( filled, seats );
	$dots.empty();
	for ( var i = 1; i <= seats; i++ ) {
		$dots.append( jQuery( '<i></i>' ).addClass( i <= filled ? 'is-filled' : '' ) );
	}
	$dots.attr(
		'title',
		seats + ( 1 === seats ? ' sedia' : ' sedie' )
	).attr(
		'aria-label',
		seats + ( 1 === seats ? ' sedia' : ' sedie' )
	);
}

/**
 * Aggiunge o toglie una sedia dal drawer Operazioni.
 */
function siqo_ops_seats_step( button, delta ) {
	var $button = jQuery( button );
	var $wrap   = $button.closest( '[data-siqo-ops-seats]' );
	var tableId = $wrap.attr( 'data-table-id' );
	var current = parseInt( $wrap.attr( 'data-seats' ), 10 ) || 0;
	var next    = current + delta;

	if ( ! tableId || next < 1 || next > 30 ) {
		return;
	}

	$wrap.find( 'button' ).prop( 'disabled', true );
	var request = siqo_pay_request( 'siqo_table_seats', { table_id: tableId, seats: next }, function ( data ) {
		if ( data && data.seats !== undefined ) {
			$wrap.attr( 'data-seats', data.seats );
			$wrap.find( '[data-siqo-ops-seats-value]' ).text( data.seats );
			siqo_table_seats_apply( tableId, data.seats );

			/* Se la sezione Coperti e' aperta, ricostruisce le sedie. */
			var $cover = jQuery( '[data-siqo-ops-cover]' );
			if ( $cover.length && ! $cover.attr( 'hidden' ) ) {
				siqo_ops_cover_load( tableId, '1' );
			}
		}
	});
	if ( request && request.always ) {
		request.always(function () {
			$wrap.find( 'button' ).prop( 'disabled', false );
		});
	} else {
		$wrap.find( 'button' ).prop( 'disabled', false );
	}
}

jQuery(function () {
	jQuery( document ).on( 'click', '[data-siqo-ops-cover-seat]', function () {
		var $seat   = jQuery(this);
		var $section = $seat.closest( '[data-siqo-ops-cover]' );
		var seats   = parseInt( $seat.attr( 'data-siqo-ops-cover-seat' ), 10 ) || 0;
		var current = parseInt( $section.find( '[data-siqo-ops-cover-covers]' ).val(), 10 ) || 0;
		var next    = current === seats ? seats - 1 : seats;

		$section.find( '[data-siqo-ops-cover-covers]' ).val( next );
		$section.find( '[data-siqo-ops-cover-seat]' ).each(function () {
			jQuery(this).toggleClass( 'is-selected', parseInt( jQuery(this).attr( 'data-siqo-ops-cover-seat' ), 10 ) <= next );
		});
		siqo_ops_cover_preview();
	});
	jQuery( document ).on( 'input', '[data-siqo-ops-cover-price], [data-siqo-ops-cover-manual-input]', function () {
		siqo_ops_cover_preview();
	});
	jQuery( document ).on( 'click', '[data-siqo-ops-cover-apply]', function () {
		siqo_ops_cover_apply();
	});
});

/**
 * Applica il numero di colonne scelto alla griglia tavoli.
 *
 * Su schermi stretti lascia la griglia responsive del CSS.
 */
function siqo_apply_grid_cols( cols ) {
	cols = parseInt( cols, 10 ) || 3;
	var grid   = document.querySelector( '.FO_table_grid' );
	var select = document.querySelector( '[data-plan-cols]' );

	if ( select ) {
		select.value = String( cols );
	}
	if ( ! grid ) {
		return;
	}
	if ( window.innerWidth >= 1000 ) {
		grid.style.gridTemplateColumns = 'repeat(' + cols + ', minmax(0, 1fr))';
	} else {
		grid.style.removeProperty( 'grid-template-columns' );
	}
}

jQuery(function () {
	var savedCols = 3;
	try {
		savedCols = parseInt( window.localStorage.getItem( 'siqoGridCols' ), 10 ) || 3;
	} catch ( e ) {}
	if ( savedCols < 3 || savedCols > 6 ) {
		savedCols = 3;
	}
	siqo_apply_grid_cols( savedCols );

	jQuery( document ).on( 'change', '[data-plan-cols]', function () {
		var cols = parseInt( jQuery(this).val(), 10 ) || 3;
		try {
			window.localStorage.setItem( 'siqoGridCols', String( cols ) );
		} catch ( e ) {}
		siqo_apply_grid_cols( cols );
	});

	jQuery( window ).on( 'resize.siqoGridCols', function () {
		var cols = parseInt( jQuery( '[data-plan-cols]' ).val(), 10 ) || 3;
		siqo_apply_grid_cols( cols );
	});
});

/**
 * Righe prodotto di un ordine dello storico, lette dal DOM del pannello.
 *
 * @param {string} tableId ID tavolo.
 * @param {string} orderId ID ordine.
 * @return {Array}
 */
function siqo_ops_order_items( tableId, orderId ) {
	var out = [];
	jQuery( '.fo_tab_prod[fotableid="' + tableId + '"][fo_index_story="' + orderId + '"]' ).each(function () {
		var $row = jQuery(this);
		var name = jQuery.trim( $row.find( '.FO_prod_name_manage' ).first().text() );
		var qty  = parseFloat( $row.find( 'input[fo_tab_target="qty"]' ).val() ) || 1;
		var unit = parseFloat( $row.find( 'input[fo_tab_target="price"]' ).val() ) || 0;
		if ( name ) {
			out.push( { name: name, qty: qty, total: unit * qty } );
		}
	});
	return out;
}

jQuery( document ).on( 'click', '.siqo-ops-history-row', function ( event ) {
	event.preventDefault();
	var $button = jQuery(this);
	var $items  = $button.siblings( '.siqo-ops-history-items' );
	if ( $items.is( '[hidden]' ) ) {
		$items.removeAttr( 'hidden' );
		$button.attr( 'aria-expanded', 'true' ).addClass( 'is-open' );
	} else {
		$items.attr( 'hidden', 'hidden' );
		$button.attr( 'aria-expanded', 'false' ).removeClass( 'is-open' );
	}
});

jQuery( document ).on( 'click', '[data-siqo-ops-unmerge-submit]', function ( event ) {
	event.preventDefault();
	var tableId = jQuery( 'input[name="table_ID"]' ).val() || '';
	if ( ! tableId ) {
		return;
	}
	SIQO_confirm( "siqo_table_unmerge('" + tableId + "')", 'Separare i tavoli? Gli ordini restano sul tavolo principale.' );
});

window.siqo_table_unmerge = function ( tableId ) {
	var $section = jQuery( '[data-siqo-ops-unmerge]' );
	var nonce    = $section.attr( 'data-nonce' ) || '';
	var vars     = window.siqo_ajax_view_orders_vars || {};
	var ajaxUrl  = vars.ajaxurl || '';
	ajaxUrl = typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url( ajaxUrl ) : ajaxUrl;

	if ( ! tableId || ! nonce || ! ajaxUrl ) {
		return;
	}

	jQuery.post(
		ajaxUrl,
		{ action: 'siqo_table_unmerge', nonce: nonce, table_id: tableId },
		function ( response ) {
			if ( ! response || ! response.success ) {
				var message = response && response.data && response.data.message ? response.data.message : 'Errore durante la separazione.';
				window.alert( message );
				return;
			}
			window.location.reload();
		}
	);
};

jQuery( document ).on( 'click', '[data-siqo-ops-close]', function ( event ) {
	event.preventDefault();
	SIQO_table_ops_close();
});

jQuery( document ).on( 'keydown', function ( event ) {
	if ( event.key === 'Escape' && jQuery( '[data-siqo-table-ops].is-open' ).length ) {
		SIQO_table_ops_close();
	}
});


/**
 * Apre o chiude la sessione del tavolo (ordini dei clienti dal QR).
 */
function SIQO_tab_toggle_session( button ){
	var $button = jQuery(button);
	if ( $button.hasClass('is-busy') ) {
		return;
	}

	var footer = jQuery('.FO_flash_tab_footer');
	var ajaxUrl = footer.attr('data-session-ajax') || ( window.siqo_ajax_view_orders_vars && siqo_ajax_view_orders_vars.ajaxurl ) || '';
	if ( typeof siqo_move_ajax_url === 'function' ) {
		ajaxUrl = siqo_move_ajax_url( ajaxUrl );
	}
	var nonce = footer.attr('data-session-nonce') || '';
	var tableId = $button.attr('fotableid') || jQuery('input[name="table_ID"]').val();
	var attivo = String( $button.attr('data-active') ) === '1';

	if ( ! ajaxUrl || ! nonce || ! tableId ) {
		return;
	}

	$button.addClass('is-busy').attr('aria-disabled', 'true');

	jQuery.ajax({
		type: 'POST',
		url: ajaxUrl,
		data: {
			action: attivo ? 'siqo_table_close' : 'siqo_table_open',
			do: attivo ? 'close' : 'open',
			table_id: tableId,
			_siqo_nonce: nonce
		},
		success: function( response ){
			if ( ! response || ! response.success ) {
				$button.removeClass('is-busy').attr('aria-disabled', 'false');
				if ( response && response.data && response.data.message ) {
					SIQO_alert( '', response.data.message );
				}
				return;
			}
			var nuovoStato = !! response.data.active;
			$button.attr('data-active', nuovoStato ? '1' : '0');
			SIQO_tab_update_footer_buttons( jQuery('.fo_table_cell[fo_tableid="' + tableId + '"]').attr('fotable_status'), nuovoStato );
			jQuery('[data-siqo-ops-session-label]').text( nuovoStato ? 'Ordini QR aperti' : 'Ordini QR chiusi' );

			var $card = jQuery('.fo_table_cell[fo_tableid="' + tableId + '"]');
			$card.attr('data-session-active', nuovoStato ? '1' : '0');
			$card.find('.fo_session_state')
				.toggleClass('is-open', nuovoStato)
				.text( nuovoStato ? ( $card.attr('data-session-open-label') || 'Aperto' ) : ( $card.attr('data-session-closed-label') || 'Chiuso' ) );

			jQuery('.siqo-table-chip[data-table-id="' + tableId + '"]').each(function(){
				var $chip = jQuery(this);
				$chip.toggleClass('is-active', nuovoStato);
				$chip.find('.siqo-table-toggle')
					.toggleClass('is-open', ! nuovoStato)
					.toggleClass('is-close', nuovoStato)
					.attr('data-do', nuovoStato ? 'close' : 'open')
					.attr('aria-pressed', nuovoStato ? 'true' : 'false')
					.text( nuovoStato ? 'Chiudi' : 'Apri' );
				if ( response.data.label ) {
					$chip.find('.siqo-table-chip-status').text( response.data.label );
				}
			});

			$button.removeClass('is-busy').attr('aria-disabled', 'false');
		},
		error: function(){
			$button.removeClass('is-busy').attr('aria-disabled', 'false');
		}
	});
}
function SIQO_tab_Card_hide(){
	jQuery('.fo_tab_show').hide();
	window.siqoOrderMode = 'table';
	jQuery('.FO_flash_tab_order_container').removeClass('siqo-delivery-mode');
	jQuery('[data-siqo-delivery-bar]').attr('hidden', 'hidden');
	SIQO_restore_theme_chrome();
}

function SIQO_confirm( call_b, text, text_v = '', text_f = '' ){
	SIQO_toggle_header_footer();
	SIQO_set_theme_chrome( false );
	// jQuery('.fo_tab_show').hide();
	if (text_v == '') {text_v = ' si '}
	if (text_f == '') {text_f = ' no '}
	var ELconfirm = '';
	ELconfirm += '<div class="SIQO_confirm_container">';
		ELconfirm += '<div class="Advanced_Card_background"></div>';
		ELconfirm += '<div class="SIQO_confirm_message">';
			ELconfirm += '<p style="flex-basis:100%;">'+text+'</p>';
		ELconfirm += '<button style="margin-right:auto;min-width:75px;" class="fo_button" onclick="jQuery(this).closest(`.SIQO_confirm_container`).remove();'+call_b+'">'+
			text_v+'</button>';
		ELconfirm += '<button style="margin-left:auto;min-width:75px;" class="fo_button" onclick="jQuery(this).closest(`.SIQO_confirm_container`).remove();">'+
			text_f+'</button>';
			ELconfirm += '</div>';
		ELconfirm += '</div>';
	ELconfirm += '</div>';
	jQuery('body').append(ELconfirm);
}

function SIQO_alert( call_b, text, text_v = '' ){
	SIQO_toggle_header_footer();
	SIQO_set_theme_chrome( false );
	// jQuery('.fo_tab_show').hide();
	if (text_v == '') {text_v = ' OK '}
	var ELconfirm = '';
	ELconfirm += '<div class="SIQO_confirm_container">';
		ELconfirm += '<div class="Advanced_Card_background"></div>';
		ELconfirm += '<div class="SIQO_confirm_message">';
			ELconfirm += '<p style="flex-basis:100%;">'+text+'</p>';
		ELconfirm += '<button style="margin-left:auto;margin-right:auto;min-width:75px;" class="fo_button" onclick="jQuery(this).closest(`.SIQO_confirm_container`).remove();'+call_b+'">'+
			text_v+'</button>';
			ELconfirm += '</div>';
		ELconfirm += '</div>';
	ELconfirm += '</div>';
	jQuery('body').append(ELconfirm);
}

function SIQO_tab_clear_table( def_confirm = false, hide = true ){
	if ( def_confirm == false ) {
		/*
		 * Gli id dei testi di conferma sono stati rinominati da SIQO_* a fo_*
		 * durante il refactor, ma qui era rimasto il vecchio prefisso: .text()
		 * su un elemento inesistente restituiva stringa vuota, quindi la
		 * conferma non compariva e il tavolo non veniva mai liberato.
		 * Ora legge il nuovo id e, se manca, usa un testo di riserva: questa
		 * funzione non deve poter fallire in silenzio.
		 */
		var clearText = jQuery('#fo_tab_clear_table_text').text() || jQuery('#SIQO_tab_clear_table_text').text() || 'Sicuro di voler LIBERARE il tavolo?';
		SIQO_confirm('SIQO_tab_clear_table(true)', clearText);
		return false;
	}
	// jQuery('.FOloadingCardPublic').show();
	jQuery('.FO_flash_tab_order_container').find('.FOloadingCardPublic').fadeOut();

	jQuery('.fo_table_cell[fo_tableid="'+jQuery('input[name="table_ID"]').val()+'"]').attr('onclick','return false;');
	// jQuery(".FOloadingCardPublicMain").fadeOut(200);
	jQuery('.fo_table_cell[fo_tableid="'+jQuery('input[name="table_ID"]').val()+'"] .FOloadingTable').show();
	if (hide) {
		SIQO_tab_Card_hide();
	}
	jQuery.ajax({
		type: 'POST',
		url: ( typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url( siqo_ajax_view_orders_vars.ajaxurl ) : siqo_ajax_view_orders_vars.ajaxurl ),
		data: {
		    action: 'SIQO_flash_tab_clear_table',
		    nonce: siqo_ajax_view_orders_vars.nonce,
		    table_name_cpt: jQuery('input[name="table_name_cpt"]').val(),
		    table_id: jQuery('input[name="table_ID"]').val(),
		    _siqononce_flash_tab_order: jQuery('input[name="_siqononce_flash_tab_order"]').val(),
		    // def_confirm: def_confirm,
		},
		success: function (response) {
			console.log(response);
			/*
			 * Selettore senza prefisso .FO_table_grid.
			 *
			 * In vista mappa le card vengono spostate dentro .siqo-plan-canvas,
			 * quindi `.FO_table_grid [fo_tableid=...]` non trovava nulla e il
			 * tavolo restava "Occupato" a schermo anche dopo una liberazione
			 * andata a buon fine lato server.
			 */
			var $cella = jQuery('.fo_table_cell[fo_tableid="' + response.table_id + '"]');
			jQuery('.fo_order_table_story[fotableid="'+response.table_id+'"][fo_order_id]').remove();
			jQuery('.fo_tab_prod[fo_type="story"][fotableid="'+response.table_id+'"]').remove();
			$cella.attr('fotable_status','0');
			$cella.attr('data-table-status-label', jQuery('#fo_tab_table_status_free_text').text());
			$cella.css('backgroundColor','var(--fo-tab-1)');
			$cella.find('.fo_status_string').text(jQuery('#fo_tab_table_status_free_text').text());
			$cella.find('.fo_tab_notify').hide();

			// jQuery('.FO_flash_tab_order_container').find('.FOloadingCardPublic').fadeOut();
			// SIQO_tab_Card_hide();
			jQuery(".FOloadingCardPublicMain").fadeOut(200);
			jQuery('.fo_table_cell[fo_tableid="'+response.table_id+'"]').attr('onclick','SIQO_tab_Card_show(this)');
			jQuery('.fo_table_cell[fo_tableid="'+response.table_id+'"] .FOloadingTable').hide();
			return;
		}
	});
}


function siqo_clear_all_tables( def_confirm = false ){
	if ( def_confirm == false ) {
		SIQO_confirm(
			'siqo_clear_all_tables(true)',
			'Liberare tutti i tavoli? Gli ordini aperti verranno archiviati (restano nello storico, non nel conto). I tavoli con pagamenti parziali saranno saltati.'
		);
		return false;
	}
	jQuery('.FOloadingCardPublic').show();
	jQuery('.FO_flash_tab_order_container').find('.FOloadingCardPublic').fadeOut();

	jQuery('.fo_table_cell').attr('onclick','return false;');
	jQuery('.FOloadingTable').show();
	SIQO_tab_Card_hide();
	SIQO_statistics_hide();

	jQuery.ajax({
		type: 'POST',
		url: ( typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url( siqo_ajax_view_orders_vars.ajaxurl ) : siqo_ajax_view_orders_vars.ajaxurl ),
		data: {
		    action: 'SIQO_flash_tab_clear_all_tables',
		    nonce: siqo_ajax_view_orders_vars.nonce,
		    _siqononce_flash_tab_order: jQuery('input[name="_siqononce_flash_tab_order"]').val(),
		},
		success: function (response) {
			console.log(response);
			jQuery('.fo_order_table_story[fo_order_id]').remove();
			jQuery('.fo_tab_prod[fo_type="story"]').remove();
			jQuery('.fo_table_cell').attr('fotable_status','0');
			jQuery('.fo_table_cell').css('backgroundColor','var(--fo-tab-1)');
			jQuery('.fo_table_cell').find('.fo_status_string').text(jQuery('#fo_tab_table_status_free_text').text());
			jQuery('.fo_table_cell .fo_table_seats i').removeClass('is-filled');
			jQuery('.fo_table_cell').attr('data-table-status-label', jQuery('#fo_tab_table_status_free_text').text());

			jQuery(".FOloadingCardPublicMain").fadeOut(200);
			jQuery('.fo_table_cell').attr('onclick','SIQO_tab_Card_show(this)');
			jQuery('.fo_table_cell').find('.fo_tab_notify').hide();
			jQuery('.FOloadingTable').hide();

			var message = 'Tavoli liberati: ' + ( response && response.freed ? response.freed : 0 ) + '.';
			if ( response && response.archived ) {
				message += ' Ordini archiviati: ' + response.archived + '.';
			}
			if ( response && response.skipped && response.skipped.length ) {
				message += ' Saltati per pagamenti parziali: ' + response.skipped.join(', ') + '.';
			}
			SIQO_alert( '', message );
			window.location.reload();
		},
		error: function () {
			jQuery('.fo_table_cell').attr('onclick','SIQO_tab_Card_show(this)');
			jQuery('.FOloadingTable').hide();
			SIQO_alert( '', 'Non è stato possibile liberare i tavoli. Riprova.' );
		}
	});
}

function SIQO_tab_go_order(input){
	text = jQuery('#fo_tab_go_order_text').text();
	// if (confirm(text) == true) {
		jQuery('.FOloadingCardPublic').show();
		if (jQuery(input).attr('fo_order_type') == 'new_order') {
			SIQO_order_tab_ajax();
		} else if(jQuery(input).attr('fo_order_type') == 'modify_order'){
		} else{ }
	// }
}

// in the pay function:   (input = '.fo_pay_ajax_container',action= 'SIQO_flash_tab_pay_ajax' )
function SIQO_order_tab_ajax(input = '.fo_column_riepilogo', action = 'SIQO_flash_tab_order_ajax'){
	if (action === 'SIQO_flash_tab_pay_ajax') {
		if (window.SIQO_pay_in_flight) {
			console.log('Pagamento già in corso.');
			return;
		}
		window.SIQO_pay_in_flight = true;
	}
	var table = jQuery(input);
	var item;
	var siqo_is_delivery = window.siqoOrderMode === 'delivery';
	var siqo_delivery_snapshot = null;
	if ( siqo_is_delivery ) {
		siqo_delivery_snapshot = {
			type: jQuery( '[data-siqo-delivery-type]' ).val() || 'delivery',
			channel: jQuery( '[data-siqo-delivery-channel]' ).val() || 'interno',
			name: jQuery( '[data-siqo-delivery-name]' ).val() || '',
			phone: jQuery( '[data-siqo-delivery-phone]' ).val() || '',
			address: jQuery( '[data-siqo-delivery-address]' ).val() || '',
			scheduled: jQuery( '[data-siqo-delivery-scheduled]' ).val() || '',
			fee: jQuery( '[data-siqo-delivery-fee]' ).val() || '0',
			notes: jQuery( '[data-siqo-delivery-notes]' ).val() || ''
		};
	}
	var foserial = jQuery(table).find('input, textarea').serializeArray();
	/*
	 * I coupon vanno letti SUBITO, prima di chiudere i pannelli.
	 *
	 * Piu' sotto il codice chiama `SIQO_pay_tab_Card_hide()`, che a sua volta
	 * esegue `SIQO_reset_pay_discounts()` svuotando la lista dei coupon
	 * applicati. La lettura avveniva DOPO quella pulizia, quindi
	 * `coupon_codes` arrivava sempre vuoto al server: lo sconto si vedeva a
	 * schermo ma l'ordine veniva creato a prezzo pieno.
	 */
	var siqo_pending_coupon_codes = siqo_pay_coupon_codes();
	var foserialmap = foserial.map(({ name, value }) => ({ [name]: value }));
	foserialmap = foserial.map(item => {
	    var container = {};
	    container[item.name] = item.value;
	    return container;
	}); 
		var Src_custom = jQuery('.FO_customers_container input').serializeArray();
	var Src_customers = Src_custom.map(({ name, value }) => ({ [name]: value }));
	Src_customers = Src_custom.map(item => {
	    var Src_container = {};
	    Src_container[item.name] = item.value;
	    return Src_container;
	}); 
	console.log(Src_customers);

	var created_via = 'tab_ajax';
	if (action == 'SIQO_flash_tab_pay_ajax') {
		created_via = 'pay_tab';
		console.log(' Pay order submitted sucessfully !!! ');
	}else{
		console.log(' order submitted sucessfully !!! ');
	}

	jQuery('.FO_flash_tab_order_container').find('.FOloadingCardPublic').fadeOut();
	jQuery(".FOloadingCardPublicMain").fadeOut(200);

	jQuery('.fo_table_cell[fo_tableid="'+jQuery('input[name="table_ID"]').val()+'"] .FOloadingTable').show();
	jQuery('.fo_table_cell[fo_tableid="'+jQuery('input[name="table_ID"]').val()+'"]').attr('onclick','return false;');

	jQuery('.fo_column_story .fo_title_all[fotableid="'+jQuery('input[name="table_ID"]').val()+'"]')
		.after('<div class="fo_button fo_story fo_order_table_story" fotableid="'+jQuery('input[name="table_ID"]').val()+'" fo_status="Loading" > Loading </div>');

	var Ghost = jQuery(input).find('.fo_tab_prod').clone();
	// Ghost.attr('onclick','');
	jQuery('.fo_ghost_draft').append('<div fotableid="'+jQuery('input[name="table_ID"]').val()+'" index="'+jQuery('.fo_tab_prod_ghost_draft_index').text()+'" fo_status="Loading"></div>');
	jQuery('.fo_ghost_draft [fotableid="'+jQuery('input[name="table_ID"]').val()+'"][index="'+jQuery('.fo_tab_prod_ghost_draft_index').text()+'"]').append( Ghost );
	jQuery('.fo_tab_prod_ghost_draft_index').text( parseInt(jQuery('.fo_tab_prod_ghost_draft_index').text()) +1 );

	jQuery(input).find('.fo_tab_prod').remove();
	SIQO_tab_Card_hide();
	SIQO_pay_tab_Card_hide();

	// console.log(jQuery('input[name="user_ID"]').val());
	
	var siqo_pay_extra = {};
	if (action === 'SIQO_flash_tab_pay_ajax') {
		var siqo_panel_total = siqo_pay_panel_total();
		siqo_pay_extra.siqo_pay_total = isNaN(siqo_panel_total) ? '' : siqo_panel_total.toFixed(2);
		siqo_pay_extra.tenders = JSON.stringify(siqo_pay_collect_tenders());
		if (jQuery('[data-siqo-emit-fiscal]').length) {
			siqo_pay_extra.emit_fiscal = jQuery('[data-siqo-emit-fiscal]').prop('checked') ? 1 : 0;
		}
	}

	var siqo_delivery_payload = siqo_delivery_snapshot;

	jQuery.ajax({
		type: 'POST',
		url: ( typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url( siqo_ajax_view_orders_vars.ajaxurl ) : siqo_ajax_view_orders_vars.ajaxurl ),
		data: jQuery.extend({
			action: action,
			nonce: siqo_ajax_view_orders_vars.nonce,
			table_name_cpt: siqo_is_delivery ? '' : jQuery('input[name="table_name_cpt"]').val(),
			order_note: jQuery('textarea[name="order_note"]').val(),
			table_id: siqo_is_delivery ? 0 : jQuery('input[name="table_ID"]').val(),
			table_total: jQuery('input[name="table_total"]').val(),
			siqo_order_mode: siqo_is_delivery ? 'delivery' : 'table',
			siqo_delivery: siqo_delivery_payload,

			user_id: jQuery('input[name="user_ID"]').val(),
			// customer_id: jQuery('input[name="customer_ID"]').val(),
			// N_customers: N_customers,
			S_customers: Src_customers,
			customer_type: jQuery('input[name="customer_type"]').prop('checked'),
			customer_email: siqo_pay_customer_email(),
			customer_id: siqo_pay_customer_id(),
			coupon_codes: siqo_pending_coupon_codes,
			created_via: created_via,
			foserial: foserial,
			foserialmap: foserialmap,
			_siqononce_flash_tab_order: jQuery('input[name="_siqononce_flash_tab_order"]').val(),
		}, siqo_pay_extra),
		success: function (response) {
			console.log(response);

			/*
			 * Se il server risponde con qualcosa che non e' un oggetto (output
			 * inatteso, warning PHP, BOM, pagina di errore) non dobbiamo
			 * lasciare il tavolo bloccato su "return false": lo rendiamo di
			 * nuovo cliccabile e avvisiamo l'operatore.
			 */
			if ( ! response || 'object' !== typeof response ) {
				var siqoFallbackTable = jQuery('input[name="table_ID"]').val();
				jQuery('.fo_table_cell[fo_tableid="' + siqoFallbackTable + '"]')
					.attr('onclick', 'SIQO_tab_Card_show(this)')
					.find('.FOloadingTable').hide();
				SIQO_alert('', 'Risposta non valida dal server. Ricarica la pagina e riprova.');
				return;
			}
			if ( ! response.table_id ) {
				response.table_id = jQuery('input[name="table_ID"]').val();
			}

			if ( siqo_is_delivery ) {
				var deliveryId = String( response.order_id || '' ).replace( /"/g, '' );
				SIQO_alert( '', 'Ordine delivery #' + deliveryId + ' creato. Lo trovi nella board Delivery.' );
				var deliveryUrl = jQuery( 'a[href*="view=delivery"]' ).first().attr( 'href' ) || '/gestione/?view=delivery';
				window.location.href = deliveryUrl;
				return;
			}

			if (response && response.warning) {
				siqo_pay_show_warning(response.warning);
			}

			if (action === 'SIQO_flash_tab_pay_ajax') {
				// Pagato: il pannello torna pulito per il prossimo tavolo.
				SIQO_pay_tenders_reset('', true);
			}

			/*
			 * La card del tavolo va aggiornata ovunque si trovi.
			 *
			 * Il selettore era `.FO_table_grid [fo_tableid=...]`: in vista mappa
			 * le card vivono in `.siqo-plan-canvas`, quindi dopo aver creato un
			 * ordine il tavolo continuava a mostrare "Libero" a schermo mentre
			 * nel database era gia' occupato. L'operatore se ne accorgeva solo
			 * ricaricando la pagina.
			 */
			jQuery('.fo_table_cell[fo_tableid="'+response.table_id+'"]')
				.attr('fotable_status','1')
				.attr('data-table-status-label', jQuery('#fo_tab_table_status_close_text').text())
				.css('backgroundColor','var(--fo-tab-2)')
				.find('.fo_status_string')
				.text(jQuery('#fo_tab_table_status_close_text').text());
			jQuery('.fo_table_cell').removeClass('fo_tab_prod_last_modify');

			jQuery('.fo_ghost_draft [fotableid="'+response.table_id+'"][fo_status="Loading"] .fo_tab_prod').each(function(i,e){
				var story = jQuery(e).clone();
				console.log(story);
				story.attr('fo_index_story',response.order_id);
				story.attr('fotableid',response.table_id);
				story.attr('fo_index',jQuery('.fo_tab_prod_index_story').text());
				story.removeClass('fo_tab_prod_modify');
				story.addClass('fo_story');

				story.attr('fo_modificable','false');
				story.attr('fo_type','story');

				story.css('display','none');
				story.find('.fo_tab_prod_remove').remove();
				jQuery('.fo_column_story').append(story);
			});
			jQuery('.fo_ghost_draft [fotableid="'+response.table_id+'"][fo_status="Loading"]').remove();

			jQuery('.fo_order_table_story[fotableid="'+response.table_id+'" ][fo_status="Loading"]').attr('fo_order_id', response.order_id);
			jQuery('.fo_order_table_story[fotableid="'+response.table_id+'"][fo_status="Loading"]').attr('onclick', 'fo_filter_tab_story(this,`'+response.order_id+'`)');
			jQuery('.fo_order_table_story[fotableid="'+response.table_id+'"][fo_status="Loading"]').html( '<span class="siqo-history-id">#'+response.order_id+'</span> <span class="siqo-history-date">'+(response.order_date || '')+'</span>' );

			jQuery('.fo_order_table_story[fotableid="'+response.table_id+'" ][fo_status="Loading"]').attr('fo_status', 'completed');

			if (action != 'SIQO_flash_tab_pay_ajax') {
				jQuery('.fo_table_cell[fo_tableid="'+response.table_id+'"]')
					.attr('fotable_status','1')
					.attr('data-table-status-label', jQuery('#fo_tab_table_status_close_text').text())
					.find('.fo_status_string')
					.text(jQuery('#fo_tab_table_status_close_text').text());
			} else{
				/*
				 * Pagamento riuscito: il tavolo torna LIBERO.
				 * Il selettore era `.FO_table_grid [fo_tableid]`, ma in vista
				 * mappa le card vivono in .siqo-plan-canvas: il tavolo restava
				 * "Occupato" a schermo anche se il pagamento era andato a buon
				 * fine. Ora si aggiorna la card ovunque si trovi.
				 */
				jQuery('.fo_table_cell[fo_tableid="'+response.table_id+'"]')
					.attr('fotable_status','0')
					.attr('data-table-status-label', jQuery('#fo_tab_table_status_free_text').text())
					.css('backgroundColor','var(--fo-tab-1)');
				jQuery('.fo_table_cell[fo_tableid="'+response.table_id+'"]').find('.fo_status_string')
					.text(jQuery('#fo_tab_table_status_free_text').text());
				jQuery('.fo_table_cell[fo_tableid="'+response.table_id+'"]').find('.fo_tab_notify').hide();

				jQuery('.fo_order_table_story[fotableid="'+response.table_id+'"][fo_order_id]').remove();
				jQuery('.fo_tab_prod[fo_type="story"][fotableid="'+response.table_id+'"]').remove();
			}

			jQuery('.fo_table_cell[fo_tableid="'+response.table_id+'"]').attr('onclick','SIQO_tab_Card_show(this)');
			jQuery('.fo_table_cell[fo_tableid="'+response.table_id+'"] .FOloadingTable').hide();

			return;
		},
		/*
		 * Senza questo handler un errore del server (nonce scaduto, timeout,
		 * fatal PHP, 500) lasciava il loader a girare all'infinito: il
		 * `complete` non lo nascondeva e `SIQO_pay_in_flight` restava `true`,
		 * quindi il pagamento successivo usciva subito senza fare nulla.
		 * L'operatore doveva ricaricare la pagina. Qui si ripristina tutto.
		 */
		error: function (xhr) {
			var msg = 'Errore di comunicazione con il server.';
			if (xhr && xhr.responseJSON && xhr.responseJSON.data) {
				msg = typeof xhr.responseJSON.data === 'string'
					? xhr.responseJSON.data
					: (xhr.responseJSON.data.message || msg);
			}
			window.alert(msg);

			// La conferma torna usabile: l'operatore deve poter correggere e riprovare.
			jQuery('.fo_pay_table_button').prop('disabled', false).removeAttr('title');

			// Il tavolo torna cliccabile e il suo loader sparisce.
			jQuery('.fo_table_cell[fo_tableid="' + jQuery('input[name="table_ID"]').val() + '"]')
				.attr('onclick', 'SIQO_tab_Card_show(this)')
				.find('.FOloadingTable').hide();

			// Le righe "Loading" provvisorie non restano appese nello storico.
			jQuery('.fo_ghost_draft [fo_status="Loading"]').remove();
			jQuery('.fo_order_table_story[fo_status="Loading"]').remove();
		},
		//error: function(response){
		//	console.log(response);
		//}
		complete: function(){
			if (action === 'SIQO_flash_tab_pay_ajax') {
				window.SIQO_pay_in_flight = false;
			}
			// Qualunque sia l'esito, il loader non deve restare acceso.
			jQuery('.FOloadingCardPublic, .FOloadingCardPublicMain, .FOloadingMessage').stop(true, true).fadeOut(200);
			jQuery('.fo_table_cell .FOloadingTable').hide();
			/*
			 * Rete di sicurezza: il tavolo inviato deve tornare cliccabile
			 * anche se la risposta e' andata persa o non e' stata parsata.
			 */
			var siqoCompleteTable = jQuery('input[name="table_ID"]').val();
			if (siqoCompleteTable) {
				jQuery('.fo_table_cell[fo_tableid="' + siqoCompleteTable + '"]')
					.attr('onclick', 'SIQO_tab_Card_show(this)')
					.find('.FOloadingTable').hide();
			}
		}
	});
}




function siqo_tab_hystory_space( input, target, sc_target = '' ){
	// if ( window.screen.width > 1100 ) {
	// 	// if (jQuery(input).find('.fo_tab_prod').length) {
	// 		// jQuery(target).find('.fo_tab_prod').css('scale', 0.2);
	// 		jQuery(target).find('.fo_tab_prod').css('height', '30px');
	// 		jQuery(target).find('.fo_tab_prod').css('width', '45px');
	// 		// jQuery(target).css('height', '40px');
	// 		jQuery(target).css("font-size", "15px");
	// 		// jQuery(target).find('.fo_tab_prod_remove').slideUp();
	// 		// jQuery(input).find('.fo_tab_prod').css('scale', 1);
	// 		jQuery(input).find('.fo_tab_prod').css('height', '90px');
	// 		jQuery(input).find('.fo_tab_prod').css('width', '90px');
	// 		// jQuery(input).css('height', 'calc(50% - 55px)');
	// 		jQuery(input).css("font-size", "");
	// 		jQuery(input).find('.fo_tab_prod_remove').slideDown();
	// 	// }
	// }

jQuery('.fo_column_story, .fo_column_riepilogo, .fo_column_products').removeClass('fo_area_expanded_full');
jQuery('.fo_column_story, .fo_column_riepilogo, .fo_column_products').removeClass('fo_area_expanded_med');
jQuery('.fo_column_story, .fo_column_riepilogo, .fo_column_products').removeClass('fo_area_expanded_thin');

	jQuery(input).addClass('fo_area_expanded_full');
	// jQuery(input).removeClass('fo_area_expanded_thin');
	jQuery(target).addClass('fo_area_expanded_thin');
	// jQuery(target).removeClass('fo_area_expanded_full');
	jQuery(sc_target).addClass('fo_area_expanded_thin');
	// jQuery(sc_target).removeClass('fo_area_expanded_full');
}

function siqo_tab_empty_section( target ){
	jQuery(target).find('.fo_tab_prod').remove();
	SIQO_calc_totals();
}





function siqo_keyboard_qty_value( number ){
	jQuery('.fo_target_qty_prod').val( parseInt(jQuery('.fo_target_qty_prod').val()) + number);
	if( jQuery('.fo_target_qty_prod').val() < 1 ){
		jQuery('.fo_target_qty_prod').val(1);
	}
	siqo_tab_parse_qty( jQuery('.fo_target_qty_prod') );
	// jQuery('.fo_target_qty_prod').attr('value',)
}





// function SIQO_update_table_page(){
// 	setInterval(function () {
//         jQuery.ajax({
//             type: 'POST',
//             url: siqo_ajax_view_orders_vars.ajaxurl,
//             data: {
//                 action: 'SIQO_check_for_orders',
//                 nonce: siqo_ajax_view_orders_vars.nonce,
//                 last_order_id: jQuery('#result-container tr:nth-child(1)').attr('orderid'),
//                 last_order_data: jQuery('#result-container tr:nth-child(1)').attr('orderdata'),
//                 order_id_table: order_id_table,
//             },
//             success: function (response) {
//                 console.log(response);
//                 if ( response.updateNeeded ) {
//                     if (response.newOrders.length) {
//                         response.newOrders.forEach(function(order) {
//                             if ( jQuery('#result-container tr:nth-child(1)').attr('orderid') != order.id ) {
//                                 SIQO_append_to_order( order, response.string );
//                                 SIQO_play_sound_notify();
//                                 SIQO_inizialize_timer();
//                             }
//                         });
//                     }
//                 }
//                 return;
//             }
//         });
//         SIQO_hide_duplicate_orders();
//     }, 1000 );
// }
function SIQO_pay_tab_Card_show( input ){
	jQuery('.FO_flash_tab_order_pay_container').addClass('is-open');
	jQuery('.fo_pay_tab_show').show();

	/*
	 * Il pannello e' uno solo per la pagina: si riparte sempre dallo stato
	 * iniziale del server, senza ereditare righe o casella fiscale dal
	 * tavolo precedente.
	 */
	SIQO_pay_tenders_reset( jQuery(input).attr('fotableid') || jQuery('input[name="table_ID"]').val() || '', false );
	jQuery('.fo_tab_prod').removeClass('fo_tab_prod_story');
	SIQO_toggle_header_footer();
	SIQO_set_theme_chrome( false );

	jQuery('.fo_list_items').empty();
	jQuery('.fo_list_final_order').empty();
	jQuery('.fo_pay_total').empty();
	jQuery('.fo_pay_count').empty();
var tot = 0.00;
var pay_items_count = 0;

	/*
	 * Costruisce una riga del conto.
	 *
	 * Prima la riga veniva solo clonata: non aveva il pulsante per togliere
	 * l'articolo (esisteva solo nel carrello) e la quantita' usava un carattere
	 * corrotto ("\uFFFD-"). Qui la riga viene completata esplicitamente.
	 */
	function siqo_build_pay_row( source ) {
		var item_clone = jQuery( source ).clone();
		/*
		 * Il riquadro visibile del conto è il wrapper, non la riga clonata:
		 * così note e modificatori restano sempre dentro la card anche quando
		 * aggiungono più righe di testo.
		 */
		var $payRow = jQuery('<div class="siqo-pay-row"></div>');
		var item_price = parseFloat( jQuery( source ).find('[fo_tab_target="price"]').val() ) || 0;
		var item_qty = parseInt( jQuery( source ).find('[fo_tab_target="qty"]').val(), 10 ) || 1;
		var item_line_total = item_price * item_qty;

		item_clone.attr('style', '');
		item_clone.removeAttr('onclick');
		item_clone.find('.fo_pay_line_qty, .fo_pay_line_price, .siqo-pay-line-remove').remove();
		/* Il vecchio dettaglio (solo "Modifiche") viene ricostruito qui sotto completo. */
		item_clone.find('.siqo-row-item-note, .siqo-pay-line-details').remove();

		/*
		 * Dettagli dell'articolo nel conto del tavolo.
		 *
		 * Prima il "Paga tavolo" mostrava solo nome, quantità e prezzo: note,
		 * modifiche, temperatura, opzioni e varianti esistevano negli input
		 * nascosti ma non venivano mai letti. Ora l'operatore vede tutto quello
		 * che è stato ordinato, senza dover aprire l'ordine riga per riga.
		 */
		var dettagli = [];
		var payMod = jQuery.trim( String( jQuery( source ).find('[fo_tab_target="item_note"]').first().val() || '' ) );
		if ( payMod !== '' ) { dettagli.push( 'Modifiche: ' + payMod ); }

		var payNote = jQuery.trim( String( jQuery( source ).find('[fo_tab_target="note"]').first().val() || '' ) );
		if ( payNote !== '' ) { dettagli.push( 'Note: ' + payNote ); }

		var payTemp = jQuery.trim( String( jQuery( source ).find('[fo_tab_target="Temperature"]').first().val() || '' ) );
		if ( payTemp !== '' ) { dettagli.push( 'Temperatura: ' + payTemp ); }

		var payOptions = jQuery.trim( String( jQuery( source ).find('[fo_tab_target="options"]').first().val() || '' ) );
		if ( payOptions !== '' ) { dettagli.push( 'Opzioni: ' + payOptions.split(',').join(', ') ); }

		var payVariants = [];
		jQuery( source ).find('[fo_tab_target="variante"]').each(function () {
			var v = jQuery.trim( String( jQuery( this ).val() || '' ) );
			if ( v !== '' ) {
				payVariants.push( v.replace(' | ', ': ') );
			}
		});
		if ( payVariants.length ) { dettagli.push( 'Variante: ' + payVariants.join(', ') ); }

		if ( dettagli.length ) {
			var $details = jQuery('<div class="siqo-pay-line-details"></div>');
			dettagli.forEach(function ( riga ) {
				jQuery('<span class="siqo-pay-line-detail"></span>').text( riga ).appendTo( $details );
			});
			item_clone.append( $details );
		}

		item_clone.append( '<span class="fo_pay_line_qty">\u00d7' + item_qty + '</span>' );
		item_clone.append( '<span class="fo_pay_line_price">' + item_line_total.toFixed( 2 ) + '</span>' );

		var $actions = jQuery( '<span class="siqo-pay-line-actions"></span>' );
		$actions.append(
			'<button type="button" class="siqo-pay-line-remove" aria-label="Rimuovi articolo" title="Rimuovi articolo">' +
			'<span class="dashicons dashicons-trash" aria-hidden="true"></span></button>'
		);

		var pay_product_id = parseInt( jQuery( source ).attr( 'foprodid' ), 10 ) || 0;
		if ( pay_product_id > 0 ) {
			$actions.append(
				'<button type="button" class="siqo-pay-line-edit" aria-label="Modifica prezzo" title="Modifica prezzo">' +
				'<span class="dashicons dashicons-edit" aria-hidden="true"></span></button>'
			);
		}
		item_clone.append( $actions );

		$payRow.attr( 'data-siqo-order-id', jQuery( source ).attr( 'fo_index_story' ) || '' );
		$payRow.attr( 'data-siqo-product-id', pay_product_id );
		$payRow.attr( 'data-siqo-qty', item_qty );
		$payRow.attr( 'data-siqo-unit-price', item_price );

		tot = parseFloat( tot ) + item_line_total;
		pay_items_count++;

		$payRow.append( item_clone );
		return $payRow;
	}

	jQuery('.fo_tab_prod[fotableid="'+jQuery(input).attr('fotableid')+'"]').each(function(i,e){
		jQuery('.fo_list_items').append( siqo_build_pay_row( e ) );
	});
	jQuery('.fo_column_riepilogo .fo_tab_prod').each(function(i,e){
		jQuery('.fo_list_items').append( siqo_build_pay_row( e ) );
	});

	/*
	 * Chiavi stabili per le righe: ordine + prodotto + occorrenza.
	 * Servono a modificare la riga giusta anche quando lo stesso prodotto
	 * compare due volte nel conto.
	 */
	var siqoOccurrence = {};
	var siqoRowSeq = 0;
	jQuery('.FO_flash_tab_order_pay_container .fo_list_items .siqo-pay-row').each(function () {
		var $row = jQuery(this);
		var key  = String( $row.attr('data-siqo-order-id') ) + ':' + String( $row.attr('data-siqo-product-id') );
		var occ  = siqoOccurrence[key] || 0;
		siqoOccurrence[key] = occ + 1;
		siqoRowSeq++;
		$row.attr('data-siqo-occurrence', occ);
		$row.attr('data-siqo-row-key', 'p' + siqoRowSeq + '-' + Date.now());
	});
var index = 10000;
	jQuery('.fo_order_table_story[fotableid="'+jQuery(input).attr('fotableid')+'"]').each(function(i,e){
		if ( jQuery(e).attr('fo_order_id') != null ) {
			jQuery('.fo_list_final_order').append('<input type="hidden" name="['+index+i+'][orders]['+jQuery(e).attr('fo_order_id')+']" value="'+jQuery(e).attr('fo_order_id')+'">');
		}
	});
	jQuery('.fo_pay_total')
		.data('siqo-base-total', parseFloat(tot))
		.text( parseFloat(tot).toFixed(2) + jQuery('.fo_woo_symb').text() );
	SIQO_pay_tenders_reset_total( parseFloat( tot ) );
	jQuery('.fo_pay_count').text( pay_items_count );
	SIQO_init_pay_discounts();

	/*
	 * Rimozione di un articolo dal conto.
	 *
	 * La riga viene rimossa anche sul server: così il conto, il ledger e il
	 * conto virtuale restano allineati anche quando il pagamento è parziale.
	 */
	jQuery('.FO_flash_tab_order_pay_container .fo_list_items')
		.off('click.siqoPayRemove', '.siqo-pay-line-remove')
		.on('click.siqoPayRemove', '.siqo-pay-line-remove', function (event) {
			event.preventDefault();
			event.stopPropagation();
			var $row = jQuery(this).closest('.siqo-pay-row');
			var name = jQuery.trim( $row.find('.FO_prod_name_manage').first().text() ) || 'questo articolo';
			SIQO_confirm(
				"siqo_pay_remove_row('" + $row.attr('data-siqo-row-key') + "')",
				'Rimuovere "' + name + '" dal conto?'
			);
		})
		.off('click.siqoPayEdit', '.siqo-pay-line-edit')
		.on('click.siqoPayEdit', '.siqo-pay-line-edit', function (event) {
			event.preventDefault();
			event.stopPropagation();
			siqo_pay_open_price_editor( jQuery(this).closest('.siqo-pay-row') );
		});

	siqo_pay_update_summary_from_dom();
	siqo_pay_bind_tools();

	/*
	 * Lo stato server porta pagato, residuo e righe bloccate: il DOM da solo
	 * non li conosce. Non ridisegna le righe, quindi note e varianti restano.
	 */
	var siqoPayTable = jQuery( input ).attr( 'fotableid' ) || jQuery( 'input[name="table_ID"]' ).val() || '';
	if ( siqoPayTable ) {
		siqo_pay_request( 'siqo_pay_state', { table_id: siqoPayTable }, function ( data ) {
			siqo_pay_apply_state( data.state );
		});
	}
}
function SIQO_pay_tab_Card_hide( input ){
	jQuery('.fo_list_items').empty();
	jQuery('.fo_list_final_order').empty();
	jQuery('.fo_pay_total').empty();
	SIQO_reset_pay_discounts();
	jQuery('.FO_flash_tab_order_pay_container').removeClass('is-open');
	jQuery('.fo_pay_tab_show').hide();
	jQuery('.FO_customers_container').empty();
}

/**
 * Contesto AJAX del pannello Paga.
 *
 * @return {object|null}
 */
function siqo_pay_context() {
	var container = jQuery('.FO_flash_tab_order_pay_container');
	if ( ! container.length ) {
		return null;
	}
	var tableId = jQuery('input[name="table_ID"]').val() || '';
	var ajaxUrl = container.attr('data-siqo-pay-ajax') || '';
	if ( typeof siqo_move_ajax_url === 'function' ) {
		ajaxUrl = siqo_move_ajax_url( ajaxUrl );
	}
	return {
		ajax: ajaxUrl,
		nonce: container.attr('data-siqo-pay-nonce') || '',
		tableId: String( tableId )
	};
}

/**
 * Richiesta AJAX con messaggio d'errore uniforme.
 */
function siqo_pay_request( action, data, done ) {
	var ctx = siqo_pay_context();
	if ( ! ctx || ! ctx.ajax || ! ctx.nonce ) {
		return;
	}
	return jQuery.ajax({
		type: 'POST',
		url: ctx.ajax,
		dataType: 'json',
		data: jQuery.extend( { action: action, nonce: ctx.nonce }, data )
	}).done(function ( response ) {
		if ( response && response.success && response.data ) {
			done( response.data );
			return;
		}
		var message = response && response.data && response.data.message ? response.data.message : 'Operazione non riuscita.';
		SIQO_alert( '', message );
	}).fail(function ( xhr ) {
		var message = 'Errore di comunicazione con il server.';
		if ( xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) {
			message = xhr.responseJSON.data.message;
		}
		SIQO_alert( '', message );
	});
}

/**
 * Allinea l'unico strumento di pagamento al nuovo totale dopo una modifica.
 *
 * Se l'operatore ha già scritto una ripartizione manuale (più strumenti, o
 * un importo diverso dal totale precedente) non la tocchiamo: il pannello
 * mostrerà lo sbilancio e il pulsante resterà bloccato.
 */
function siqo_pay_sync_tenders_total( newTotal, previousTotal ) {
	var $rows = jQuery( '[data-siqo-pay-tenders] [data-siqo-tender-row]' );
	if ( $rows.length === 1 ) {
		var $amount = $rows.eq( 0 ).find( '[data-siqo-tender-amount]' );
		var raw     = jQuery.trim( String( $amount.val() || '' ) );
		var current = siqo_tender_parse_amount( raw );
		if (
			raw === '' ||
			( ! isNaN( previousTotal ) && previousTotal > 0 && Math.abs( current - previousTotal ) < 0.005 ) ||
			( ! isNaN( newTotal ) && Math.abs( current - newTotal ) < 0.005 )
		) {
			$amount.val( Number( newTotal ).toFixed( 2 ) );
		}
	}
	SIQO_pay_tenders_refresh();
}

/**
 * Aggiorna totale, riepilogo e blocchi dopo una modifica.
 */
function siqo_pay_apply_state( state ) {
	if ( ! state ) {
		return;
	}
	window.siqoPayState = state;

	var total = Number( state.total ) || 0;
	var previousTotal = Number( jQuery('.fo_pay_total').data( 'siqo-base-total' ) );
	jQuery('.fo_pay_total')
		.data( 'siqo-base-total', total )
		.text( siqo_pay_money( total ) );
	jQuery( '[data-siqo-pay-summary-total]' ).text( siqo_pay_money( total ) );
	jQuery( '[data-siqo-pay-summary-paid]' ).text( siqo_pay_money( state.paid ) );
	jQuery( '[data-siqo-pay-summary-remaining]' ).text( siqo_pay_money( state.remaining ) );
	jQuery( '[data-siqo-pay-footer-paid]' ).text( siqo_pay_money( state.paid ) );
	jQuery( '[data-siqo-pay-footer-remaining]' ).text( siqo_pay_money( state.remaining ) );
	jQuery( '.fo_pay_count' ).text( ( state.items || [] ).length );
	jQuery( '.siqo-pay-add' ).toggle( !! state.can_edit );
	siqo_pay_sync_cover( state );

	var $checkSelect = jQuery( '[data-siqo-pay-add-check]' );
	var checks       = state.checks || [];
	if ( checks.length > 1 ) {
		var selectedCheck = $checkSelect.val();
		$checkSelect.empty();
		checks.forEach(function ( check ) {
			$checkSelect.append(
				jQuery( '<option></option>' )
					.attr( 'value', check.id )
					.text( check.label + ' · ' + siqo_pay_money( check.remaining ) )
			);
		});
		if ( selectedCheck ) {
			$checkSelect.val( selectedCheck );
		}
		$checkSelect.removeAttr( 'hidden' );
	} else {
		$checkSelect.attr( 'hidden', 'hidden' ).empty();
	}

	var items = state.items || [];
	jQuery( '.FO_flash_tab_order_pay_container .fo_list_items .siqo-pay-row' ).each(function () {
		var $row = jQuery(this);
		if ( $row.hasClass( 'siqo-pay-cover-row' ) ) {
			return;
		}
		var oid  = String( $row.attr( 'data-siqo-order-id' ) );
		var pid  = String( $row.attr( 'data-siqo-product-id' ) );
		var occ  = String( $row.attr( 'data-siqo-occurrence' ) );
		var match = null;
		for ( var i = 0; i < items.length; i++ ) {
			if ( String( items[i].order_id ) === oid && String( items[i].product_id ) === pid && String( items[i].occurrence || 0 ) === occ ) {
				match = items[i];
				break;
			}
		}
		var editable = !!( match && match.editable && state.can_edit );
		$row.toggleClass( 'is-locked', ! editable );
		$row.find( '.siqo-pay-line-edit, .siqo-pay-line-remove' ).prop( 'disabled', ! editable );
	});

	siqo_pay_sync_tenders_total( total, previousTotal );

	var partial = Number( state.paid ) > 0.001 && ! state.closed;
	var $fullPay = jQuery( '.FO_flash_tab_order_pay_container .fo_pay_footer .fo_pay_table_button' );
	$fullPay.prop( 'disabled', partial );
	$fullPay.toggleClass( 'is-inactive', partial );
	$fullPay.attr( 'title', partial ? 'Ci sono pagamenti parziali: incassa il residuo dalla scheda Dividi conto.' : '' );
	var $warning = jQuery( '[data-siqo-pay-warning]' );
	if ( partial ) {
		$warning.text( 'Pagamenti parziali registrati: incassa il residuo dalla scheda “Dividi conto”.' ).removeAttr( 'hidden' );
	} else if ( $warning.text().indexOf( 'Pagamenti parziali' ) === 0 ) {
		$warning.attr( 'hidden', 'hidden' ).text( '' );
	}

	var split = document.querySelector( '[data-siqo-table-split]' );
	if ( split && typeof siqo_split_refresh === 'function' ) {
		siqo_split_refresh( split );
	}
}

function siqo_pay_update_summary_from_dom() {
	var total = 0;
	jQuery( '.FO_flash_tab_order_pay_container .fo_list_items .siqo-pay-row' ).each(function () {
		total += parseFloat( jQuery(this).find( '.fo_pay_line_price' ).first().text() ) || 0;
	});
	jQuery( '[data-siqo-pay-summary-total]' ).text( siqo_pay_money( total ) );
	jQuery( '.fo_pay_total' ).data( 'siqo-base-total', total );
}

/**
 * Aggiorna subito il riepilogo con lo stato del ledger (pagato/residuo).
 */
function siqo_pay_apply_billing_summary( state ) {
	if ( ! state ) {
		return;
	}
	jQuery( '[data-siqo-pay-summary-paid]' ).text( siqo_pay_money( state.paid ) );
	jQuery( '[data-siqo-pay-summary-remaining]' ).text( siqo_pay_money( state.remaining ) );
	jQuery( '[data-siqo-pay-footer-paid]' ).text( siqo_pay_money( state.paid ) );
	jQuery( '[data-siqo-pay-footer-remaining]' ).text( siqo_pay_money( state.remaining ) );
	if ( Number( state.paid ) > 0.001 ) {
		var $fullPay = jQuery( '.FO_flash_tab_order_pay_container .fo_pay_footer .fo_pay_table_button' );
		$fullPay.prop( 'disabled', true ).addClass( 'is-inactive' );
		jQuery( '[data-siqo-pay-warning]' )
			.text( 'Pagamenti parziali registrati: incassa il residuo dalla scheda “Dividi conto”.' )
			.removeAttr( 'hidden' );
	}
}

/**
 * Allinea il controllo coperto allo stato del server.
 */
function siqo_pay_sync_cover( state ) {
	var $editor = jQuery( '[data-siqo-cover-editor]' );
	if ( ! $editor.length || ! state ) {
		return;
	}
	var cover  = state.cover || {};
	var covers = parseInt( cover.covers, 10 ) || 0;
	var price  = Number( cover.price ) || 0;
	var total  = Number( cover.total ) || 0;
	var seats  = parseInt( state.seats, 10 ) || 0;

	$editor.attr( 'data-cover-applied', covers > 0 && total > 0 ? '1' : '0' );
	$editor.find( '[data-siqo-cover-covers]' ).val( covers );
	$editor.find( '[data-siqo-cover-covers-manual]' ).val( covers > 0 ? covers : '' );
	$editor.find( '[data-siqo-cover-price]' ).val( price > 0 ? siqo_pay_money( price ).replace( /\s*€\s*/, '' ) : '' );

	var $seats  = $editor.find( '[data-siqo-cover-seats]' );
	var $manual = $editor.find( '[data-siqo-cover-manual]' );
	if ( seats > 0 ) {
		$manual.attr( 'hidden', 'hidden' );
		$seats.removeAttr( 'hidden' );
		if ( String( $seats.attr( 'data-seats' ) || '' ) !== String( seats ) ) {
			$seats.attr( 'data-seats', seats ).empty();
			for ( var i = 1; i <= seats; i++ ) {
				jQuery( '<button type="button" class="siqo-cover-seat"></button>' )
					.attr( 'data-siqo-cover-seat', i )
					.attr( 'aria-label', i + ( i === 1 ? ' posto' : ' posti' ) )
					.text( i )
					.appendTo( $seats );
			}
		}
	} else {
		$seats.attr( 'hidden', 'hidden' ).empty();
		$manual.removeAttr( 'hidden' );
	}

	$seats.find( '[data-siqo-cover-seat]' ).each(function () {
		jQuery(this).toggleClass( 'is-selected', parseInt( jQuery(this).attr( 'data-siqo-cover-seat' ), 10 ) <= covers );
	});

	$editor.toggleClass( 'is-locked', ! state.can_edit );
	$editor.find( 'input, button' ).prop( 'disabled', ! state.can_edit );

	var $total = $editor.find( '[data-siqo-cover-total]' );
	if ( covers > 0 && total > 0 ) {
		$total.text( covers + ' × ' + siqo_pay_money( price ) + ' = ' + siqo_pay_money( total ) );
	} else {
		$total.text( 'Non applicato' );
	}

	var $list = jQuery( '.FO_flash_tab_order_pay_container .fo_list_items' );
	$list.find( '.siqo-pay-cover-row' ).remove();
	if ( covers > 0 && total > 0 ) {
		var $row = jQuery( '<div class="siqo-pay-row siqo-pay-cover-row"></div>' );
		$row.append( jQuery( '<div class="siqo-pay-cover-main"></div>' )
			.append( jQuery( '<span class="FO_prod_name_manage"></span>' ).text( 'Coperto · ' + covers + ( covers === 1 ? ' persona' : ' persone' ) ) ) );
		$row.append( jQuery( '<span class="siqo-pay-cover-amount"></span>' ).text( siqo_pay_money( total ) ) );
		$list.append( $row );
	}

	var $seatCard = jQuery( '.fo_table_cell[fo_tableid="' + ( state.table_id || jQuery( 'input[name="table_ID"]' ).val() || '' ) + '"]' );
	if ( $seatCard.length ) {
		$seatCard.find( '.fo_table_seats i' ).each(function ( index ) {
			jQuery(this).toggleClass( 'is-filled', index < covers );
		});
	}

	siqo_pay_update_cover_preview();
}

/**
 * Anteprima totale coperto mentre si scrive.
 */
function siqo_pay_update_cover_preview() {
	var $editor = jQuery( '[data-siqo-cover-editor]' );
	var $manual = $editor.find( '[data-siqo-cover-manual]' );
	var covers  = parseInt( $editor.find( '[data-siqo-cover-covers]' ).val(), 10 ) || 0;

	if ( ! $manual.attr( 'hidden' ) ) {
		covers = parseInt( $manual.find( '[data-siqo-cover-covers-manual]' ).val(), 10 ) || 0;
		$editor.find( '[data-siqo-cover-covers]' ).val( covers );
	}

	var price    = siqo_pay_parse_money( $editor.find( '[data-siqo-cover-price]' ).val() );
	var $apply   = $editor.find( '[data-siqo-cover-apply]' );
	var applied  = '1' === String( $editor.attr( 'data-cover-applied' ) || '0' );
	var disabled = $editor.hasClass( 'is-locked' ) || ( covers > 0 && price <= 0 );
	$apply.prop( 'disabled', disabled );

	if ( covers > 0 && price > 0 ) {
		$apply.text( 'Applica ' + siqo_pay_money( covers * price ) );
	} else if ( 0 === covers && applied ) {
		$apply.text( 'Rimuovi' );
	} else {
		$apply.text( 'Applica' );
	}
}

/**
 * Salva il coperto sul conto.
 */
function siqo_pay_save_cover() {
	var ctx = siqo_pay_context();
	if ( ! ctx || ! ctx.tableId ) {
		return;
	}
	var $editor = jQuery( '[data-siqo-cover-editor]' );
	var $manual = $editor.find( '[data-siqo-cover-manual]' );
	var covers  = parseInt( $editor.find( '[data-siqo-cover-covers]' ).val(), 10 ) || 0;
	var price   = siqo_pay_parse_money( $editor.find( '[data-siqo-cover-price]' ).val() );

	if ( ! $manual.attr( 'hidden' ) ) {
		covers = parseInt( $manual.find( '[data-siqo-cover-covers-manual]' ).val(), 10 ) || 0;
	}

	if ( covers > 0 && price <= 0 ) {
		SIQO_alert( '', 'Inserisci il prezzo del coperto.' );
		return;
	}

	siqo_pay_request( 'siqo_table_cover', { table_id: ctx.tableId, covers: covers, price: price }, function ( data ) {
		if ( data.state ) {
			siqo_pay_apply_state( data.state );
		}
	});
}

/**
 * Ricarica lo stato server del conto (dopo pagamenti parziali o split).
 */
function siqo_pay_refresh_state() {
	var ctx = siqo_pay_context();
	if ( ! ctx || ! ctx.tableId ) {
		return;
	}
	siqo_pay_request( 'siqo_pay_state', { table_id: ctx.tableId }, function ( data ) {
		siqo_pay_apply_state( data.state );
	});
}

/**
 * Apre l'editor prezzo inline su una riga.
 */
function siqo_pay_open_price_editor( $row ) {
	if ( ! $row || ! $row.length || $row.hasClass( 'is-locked' ) ) {
		return;
	}
	if ( $row.find( '.siqo-pay-price-edit' ).length ) {
		return;
	}
	var current = parseFloat( $row.attr( 'data-siqo-unit-price' ) ) || 0;
	var $price  = $row.find( '.fo_pay_line_price' ).first();
	var $editor = jQuery(
		'<span class="siqo-pay-price-edit">' +
			'<input type="number" min="0" step="0.01" inputmode="decimal" aria-label="Nuovo prezzo unitario">' +
			'<button type="button" class="siqo-pay-price-save" aria-label="Salva prezzo"><span class="dashicons dashicons-yes" aria-hidden="true"></span></button>' +
			'<button type="button" class="siqo-pay-price-cancel" aria-label="Annulla"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>' +
		'</span>'
	);
	$editor.find( 'input' ).val( current.toFixed( 2 ) );
	$price.hide().after( $editor );
	$editor.find( 'input' ).trigger( 'focus' ).trigger( 'select' );

	$editor.on( 'click', '.siqo-pay-price-cancel', function () {
		$editor.remove();
		$price.show();
	});

	$editor.on( 'click', '.siqo-pay-price-save', function () {
		var value = parseFloat( String( $editor.find( 'input' ).val() ).replace( ',', '.' ) );
		if ( isNaN( value ) || value < 0 ) {
			$editor.find( 'input' ).trigger( 'focus' );
			return;
		}
		$editor.find( 'button' ).prop( 'disabled', true );
		siqo_pay_request(
			'siqo_pay_price',
			{
				table_id: siqo_pay_context().tableId,
				order_id: $row.attr( 'data-siqo-order-id' ),
				product_id: $row.attr( 'data-siqo-product-id' ),
				occurrence: $row.attr( 'data-siqo-occurrence' ),
				price: value.toFixed( 2 )
			},
			function ( data ) {
				$row.attr( 'data-siqo-unit-price', value );
				$row.find( 'input[fo_tab_target="price"]' ).val( value.toFixed( 2 ) );
				var qty = parseFloat( $row.attr( 'data-siqo-qty' ) ) || 1;
				$price.text( ( value * qty ).toFixed( 2 ) ).show();
				$editor.remove();
				siqo_pay_apply_state( data.state );
			}
		);
	});
}

/**
 * Rimozione riga (chiamata dalla conferma).
 */
window.siqo_pay_remove_row = function ( key ) {
	var $row = jQuery( '.FO_flash_tab_order_pay_container .siqo-pay-row[data-siqo-row-key="' + key + '"]' );
	if ( ! $row.length ) {
		return;
	}
	var ctx = siqo_pay_context();
	if ( ! ctx ) {
		return;
	}
	siqo_pay_request(
		'siqo_pay_remove',
		{
			table_id: ctx.tableId,
			order_id: $row.attr( 'data-siqo-order-id' ),
			product_id: $row.attr( 'data-siqo-product-id' ),
			occurrence: $row.attr( 'data-siqo-occurrence' )
		},
		function ( data ) {
			$row.remove();
			siqo_pay_apply_state( data.state );
		}
	);
};

/**
 * Aggiunge al DOM una riga appena creata sul server.
 */
function siqo_pay_append_added_item( item ) {
	if ( ! item ) {
		return;
	}
	var ctx  = siqo_pay_context();
	var qty  = parseFloat( item.qty ) || 1;
	var unit = parseFloat( item.unit_price ) || 0;
	var idx  = 900000 + parseInt( item.item_id, 10 );
	var $row = jQuery( '<div class="siqo-pay-row is-new"></div>' );

	var $line = jQuery( '<div class="fo_tab_prod fo_story relative siqo-pay-line" fo_type="story" fo_modificable="false"></div>' );
	$line.attr( 'fotableid', ctx.tableId );
	$line.attr( 'foprodid', item.product_id );
	$line.attr( 'fo_index_story', item.order_id );
	$line.append( jQuery( '<div class="FO_prod_name_manage fo_text_fix"></div>' ).text( item.name ) );
	if ( item.image ) {
		$line.append( jQuery( '<div class="FO_prod_img"></div>' ).append( jQuery( '<img>' ).attr( 'src', item.image ) ) );
	}
	$line.append( '<input fo_tab_target="id" type="hidden" name="[' + idx + '][id][' + item.product_id + ']" value="' + qty + '">' );
	$line.append( '<input fo_tab_target="qty" type="hidden" name="[' + idx + '][qty][' + item.product_id + ']" value="' + qty + '">' );
	$line.append( '<input fo_tab_target="price" type="hidden" name="[' + idx + '][price][' + item.product_id + ']" value="' + unit.toFixed( 2 ) + '">' );

	$row.attr( 'data-siqo-order-id', item.order_id );
	$row.attr( 'data-siqo-product-id', item.product_id );
	$row.attr( 'data-siqo-occurrence', item.occurrence || 0 );
	$row.attr( 'data-siqo-qty', qty );
	$row.attr( 'data-siqo-unit-price', unit );
	$row.attr( 'data-siqo-row-key', 'p' + item.item_id + '-' + Date.now() );
	$row.append( $line );
	$row.append( '<span class="fo_pay_line_qty">×' + qty + '</span>' );
	$row.append( '<span class="fo_pay_line_price">' + ( unit * qty ).toFixed( 2 ) + '</span>' );
	$row.append(
		'<span class="siqo-pay-line-actions">' +
		'<button type="button" class="siqo-pay-line-remove" aria-label="Rimuovi articolo"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button>' +
		'<button type="button" class="siqo-pay-line-edit" aria-label="Modifica prezzo"><span class="dashicons dashicons-edit" aria-hidden="true"></span></button>' +
		'</span>'
	);

	jQuery( '.FO_flash_tab_order_pay_container .fo_list_items' ).append( $row );
}

/**
 * Ricerca e aggiunta articolo dal Paga.
 */
function siqo_pay_bind_tools() {
	var $pay = jQuery( '.FO_flash_tab_order_pay_container' );
	if ( ! $pay.length || $pay.data( 'siqoToolsBound' ) ) {
		return;
	}
	$pay.data( 'siqoToolsBound', true );

	$pay.on( 'input', '[data-siqo-cover-covers-manual], [data-siqo-cover-price]', function () {
		siqo_pay_update_cover_preview();
	});
	$pay.on( 'click', '[data-siqo-cover-seat]', function () {
		var $seat   = jQuery(this);
		var $editor = $seat.closest( '[data-siqo-cover-editor]' );
		var seats   = parseInt( $seat.attr( 'data-siqo-cover-seat' ), 10 ) || 0;
		var current = parseInt( $editor.find( '[data-siqo-cover-covers]' ).val(), 10 ) || 0;
		var next    = current === seats ? seats - 1 : seats;

		$editor.find( '[data-siqo-cover-covers]' ).val( next );
		$editor.find( '[data-siqo-cover-seat]' ).each(function () {
			jQuery(this).toggleClass( 'is-selected', parseInt( jQuery(this).attr( 'data-siqo-cover-seat' ), 10 ) <= next );
		});
		siqo_pay_update_cover_preview();
	});
	$pay.on( 'click', '[data-siqo-cover-apply]', function () {
		siqo_pay_save_cover();
	});

	$pay.on( 'click', '.siqo-pay-tab', function () {
		var target = jQuery(this).attr( 'data-siqo-pay-tab' );
		jQuery(this).addClass( 'is-active' ).attr( 'aria-selected', 'true' ).siblings( '.siqo-pay-tab' ).removeClass( 'is-active' ).attr( 'aria-selected', 'false' );
		jQuery( '[data-siqo-pay-pane]' ).removeClass( 'is-active' );
		jQuery( '[data-siqo-pay-pane="' + target + '"]' ).addClass( 'is-active' );
		if ( target === 'split' ) {
			var split = document.querySelector( '[data-siqo-table-split]' );
			if ( split && typeof siqo_split_refresh === 'function' ) {
				siqo_split_refresh( split );
			}
		}
	});

	var searchTimer = null;
	$pay.on( 'input', '[data-siqo-pay-product-search]', function () {
		var term = jQuery.trim( jQuery(this).val() );
		window.clearTimeout( searchTimer );
		if ( term.length < 2 ) {
			jQuery( '[data-siqo-pay-add-results]' ).attr( 'hidden', true ).empty();
			return;
		}
		searchTimer = window.setTimeout(function () {
			siqo_pay_request( 'siqo_pay_search', { term: term }, function ( data ) {
				var $results = jQuery( '[data-siqo-pay-add-results]' ).empty();
				var products = data.products || [];
				if ( ! products.length ) {
					$results.append( '<p class="siqo-pay-add-empty">Nessun prodotto trovato.</p>' ).removeAttr( 'hidden' );
					return;
				}
				products.forEach(function ( product ) {
					var $button = jQuery( '<button type="button" class="siqo-pay-add-result"></button>' );
					$button.attr( 'data-product-id', product.id );
					if ( product.image ) {
						$button.append( jQuery( '<img>' ).attr( 'src', product.image ).attr( 'alt', '' ) );
					}
					$button.append( jQuery( '<span class="siqo-pay-add-name"></span>' ).text( product.name ) );
					$button.append( jQuery( '<span class="siqo-pay-add-price"></span>' ).text( product.price_html ) );
					$results.append( $button );
				});
				$results.removeAttr( 'hidden' );
			});
		}, 250 );
	});

	$pay.on( 'click', '.siqo-pay-add-result', function () {
		var productId = jQuery(this).attr( 'data-product-id' );
		var ctx       = siqo_pay_context();
		if ( ! ctx ) {
			return;
		}
		var checkId = parseInt( jQuery( '[data-siqo-pay-add-check]' ).val(), 10 ) || parseInt( jQuery( '[data-siqo-split-check]' ).val(), 10 ) || 0;
		siqo_pay_request(
			'siqo_pay_add',
			{ table_id: ctx.tableId, product_id: productId, qty: 1, check_id: checkId },
			function ( data ) {
				var items = ( data.state && data.state.items ) || [];
				var newest = null;
				items.forEach(function ( item ) {
					if ( ! newest || parseInt( item.item_id, 10 ) > parseInt( newest.item_id, 10 ) ) {
						newest = item;
					}
				});
				siqo_pay_append_added_item( newest );
				siqo_pay_apply_state( data.state );
				jQuery( '[data-siqo-pay-product-search]' ).val( '' );
				jQuery( '[data-siqo-pay-add-results]' ).attr( 'hidden', true ).empty();
			}
		);
	});
}

jQuery(function () {
	siqo_pay_bind_tools();
});



function siqo_pay_customer_email() {
	var mail = jQuery('.FO_customers_container .FO_pay_customer_mail').first().text().trim();
	if (!mail || mail === '-') {
		return '';
	}
	return mail.toLowerCase();
}

function siqo_pay_customer_id() {
	var input = jQuery('.FO_customers_container input[name^="[customer_ID]"]').first();
	return input.length ? input.val() : '';
}

function SIQO_remove_pay_customer(element) {
	jQuery(element).parent().remove();
	SIQO_refresh_pay_discounts();
	siqo_pay_quote_coupons();
}

function siqo_coupon_email_match(pattern, email) {
	pattern = String(pattern || '').toLowerCase().trim();
	email = String(email || '').toLowerCase().trim();
	if (!pattern || !email) {
		return false;
	}
	if (pattern === email) {
		return true;
	}
	if (pattern.indexOf('*') === -1) {
		return false;
	}
	var escaped = pattern.replace(/[.+?^${}()|[\]\\]/g, '\\$&').replace(/\*/g, '.*');
	return new RegExp('^' + escaped + '$').test(email);
}

function siqo_parse_json(value) {
	if (!value) {
		return [];
	}
	if (typeof value === 'object') {
		return value;
	}
	try {
		var parsed = JSON.parse(value);
		return Array.isArray(parsed) ? parsed : [];
	} catch (e) {
		return [];
	}
}

function siqo_pay_coupon_codes() {
	var codes = [];
	jQuery('[data-siqo-applied-code]').each(function () {
		var code = jQuery(this).attr('data-siqo-applied-code');
		if (code && codes.indexOf(code) === -1) {
			codes.push(code);
		}
	});
	return codes;
}

function siqo_pay_coupon_message(message) {
	var box = jQuery('[data-siqo-pay-coupon-message]');
	if (!message) {
		box.prop('hidden', true).text('');
		return;
	}
	box.text(message).prop('hidden', false);
}

function siqo_pay_coupon_buttons(code) {
	return jQuery('[data-siqo-coupon]').filter(function () {
		return jQuery(this).attr('data-code') === code;
	});
}

function siqo_pay_set_coupon_applied(code, applied) {
	siqo_pay_coupon_buttons(code)
		.toggleClass('is-applied', applied)
		.attr('aria-pressed', applied ? 'true' : 'false')
		.find('.siqo-pay-coupon-action')
		.text(applied ? 'Rimuovi' : 'Aggiungi');
}

function siqo_pay_add_coupon(button) {
	var code = jQuery(button).attr('data-code');
	var emails = siqo_parse_json(jQuery(button).attr('data-emails'));
	var email = siqo_pay_customer_email();
	var label = jQuery(button).attr('data-label') || '';

	if (!code) {
		return;
	}
	if (siqo_pay_coupon_codes().indexOf(code) !== -1) {
		return;
	}
	if (emails.length) {
		if (!email) {
			siqo_pay_coupon_message('Seleziona un cliente per usare questo sconto.');
			return;
		}
		var allowed = emails.some(function (pattern) {
			return siqo_coupon_email_match(pattern, email);
		});
		if (!allowed) {
			siqo_pay_coupon_message('Questo sconto non è associato al cliente selezionato.');
			return;
		}
	}

	var minimum = parseFloat(jQuery(button).attr('data-minimum')) || 0;
	var base = parseFloat(jQuery('.fo_pay_total').data('siqo-base-total')) || 0;
	if (minimum > 0 && base < minimum) {
		siqo_pay_coupon_message('Il coupon richiede un minimo di ' + minimum.toFixed(2) + jQuery('.fo_woo_symb').text() + '.');
		return;
	}

	var chip = jQuery('<div>', {
		'class': 'siqo-pay-applied-chip',
		'data-siqo-applied-code': code
	});
	chip.append(jQuery('<span>', { 'class': 'siqo-pay-applied-code' }).text(code));
	chip.append(jQuery('<span>', { 'class': 'siqo-pay-applied-value' }).text(label));
	chip.append(
		jQuery('<button>', {
			type: 'button',
			'class': 'siqo-pay-applied-remove',
			'data-siqo-remove-coupon': code,
			'aria-label': 'Rimuovi ' + code
		}).text('×')
	);

	jQuery('[data-siqo-pay-applied-list]').append(chip);
	jQuery('[data-siqo-pay-applied]').prop('hidden', false);
	siqo_pay_set_coupon_applied(code, true);
	siqo_pay_coupon_message('');
	siqo_pay_quote_coupons();
}

function siqo_pay_remove_coupon(code) {
	if (!code) {
		return;
	}
	jQuery('[data-siqo-applied-code]').filter(function () {
		return jQuery(this).attr('data-siqo-applied-code') === code;
	}).remove();
	siqo_pay_set_coupon_applied(code, false);
	if (!jQuery('[data-siqo-applied-code]').length) {
		jQuery('[data-siqo-pay-applied]').prop('hidden', true);
	}
	siqo_pay_quote_coupons();
}

function siqo_pay_filter_coupons() {
	var term = jQuery('[data-siqo-pay-coupon-search]').val();
	term = term ? String(term).toLowerCase().trim() : '';
	jQuery('[data-siqo-coupon]').each(function () {
		var haystack = [
			jQuery(this).attr('data-code'),
			jQuery(this).attr('data-label'),
			jQuery(this).attr('title')
		].join(' ').toLowerCase();
		jQuery(this).toggle(!term || haystack.indexOf(term) !== -1);
	});
}

function SIQO_refresh_pay_discounts() {
	var email = siqo_pay_customer_email();
	var customerGroup = jQuery('[data-siqo-pay-coupon-customer]');
	var customerEmpty = jQuery('[data-siqo-pay-coupon-customer-empty]');
	var matched = 0;

	customerGroup.find('[data-siqo-coupon]').each(function () {
		var emails = siqo_parse_json(jQuery(this).attr('data-emails'));
		var allowed = !!email && emails.some(function (pattern) {
			return siqo_coupon_email_match(pattern, email);
		});
		jQuery(this).toggle(allowed);
		if (allowed) {
			matched++;
		}
	});

	customerGroup.prop('hidden', !email);
	customerEmpty.prop('hidden', !email || matched > 0);
	jQuery('[data-siqo-pay-customer-count]').text(matched ? matched : '');

	jQuery('[data-siqo-applied-code]').each(function () {
		var code = jQuery(this).attr('data-siqo-applied-code');
		var button = siqo_pay_coupon_buttons(code).first();
		if (!button.length) {
			return;
		}
		var emails = siqo_parse_json(button.attr('data-emails'));
		if (!emails.length) {
			return;
		}
		var allowed = !!email && emails.some(function (pattern) {
			return siqo_coupon_email_match(pattern, email);
		});
		if (!allowed) {
			jQuery(this).remove();
			siqo_pay_set_coupon_applied(code, false);
		}
	});

	if (!jQuery('[data-siqo-applied-code]').length) {
		jQuery('[data-siqo-pay-applied]').prop('hidden', true);
	}

	siqo_pay_filter_coupons();
	jQuery('[data-siqo-pay-general-count]').text(jQuery('[data-siqo-pay-coupon-available] [data-siqo-coupon]:visible').length || '');
}

function siqo_pay_quote_coupons() {
	var codes = siqo_pay_coupon_codes();
	var base = parseFloat(jQuery('.fo_pay_total').data('siqo-base-total')) || 0;
	var discountLine = jQuery('[data-siqo-pay-discount-line]');
	var symbol = jQuery('.fo_woo_symb').text();

	if (!codes.length) {
		jQuery('.fo_pay_total').text(base.toFixed(2) + symbol);
		discountLine.prop('hidden', true).text('');
		siqo_pay_coupon_message('');
		SIQO_pay_tenders_refresh();
		return;
	}

	var items = [];
	jQuery('.fo_list_items .fo_tab_prod').each(function () {
		var productId = parseInt(jQuery(this).attr('foprodid'), 10) || 0;
		var qty = parseInt(jQuery(this).find('[fo_tab_target="qty"]').val(), 10) || 1;
		var price = parseFloat(jQuery(this).find('[fo_tab_target="price"]').val()) || 0;
		if (productId) {
			items.push({ product_id: productId, qty: qty, price: price });
		}
	});

	if (!items.length || typeof siqo_ajax_view_orders_vars === 'undefined') {
		return;
	}

	jQuery('.fo_pay_total').addClass('is-loading');
	jQuery.ajax({
		type: 'POST',
		url: ( typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url( siqo_ajax_view_orders_vars.ajaxurl ) : siqo_ajax_view_orders_vars.ajaxurl ),
		dataType: 'json',
		data: {
			action: 'SIQO_pay_coupon_quote',
			nonce: siqo_ajax_view_orders_vars.nonce,
			items: items,
			coupons: codes,
			customer_email: siqo_pay_customer_email()
		}
	}).done(function (response) {
		if (!response || !response.success || !response.data) {
			siqo_pay_coupon_message(response && response.data && response.data.message ? response.data.message : 'Impossibile calcolare lo sconto.');
			return;
		}
		var data = response.data;
		jQuery('.fo_pay_total').text(parseFloat(data.total).toFixed(2) + symbol);
		if (parseFloat(data.discount_total) > 0) {
			discountLine.text('- ' + parseFloat(data.discount_total).toFixed(2) + symbol).prop('hidden', false);
		} else {
			discountLine.prop('hidden', true).text('');
		}
		if (data.errors && data.errors.length) {
			siqo_pay_coupon_message(data.errors.map(function (error) {
				return error.message;
			}).join(' '));
		} else {
			siqo_pay_coupon_message('');
		}
		SIQO_pay_tenders_refresh();
	}).fail(function () {
		siqo_pay_coupon_message('Impossibile calcolare lo sconto. Riprova.');
	}).always(function () {
		jQuery('.fo_pay_total').removeClass('is-loading');
	});
}

function SIQO_init_pay_discounts() {
	jQuery('[data-siqo-pay-applied-list]').empty();
	jQuery('[data-siqo-pay-applied]').prop('hidden', true);
	jQuery('[data-siqo-pay-discount-line]').prop('hidden', true).text('');
	jQuery('[data-siqo-pay-coupon-message]').prop('hidden', true).text('');
	jQuery('[data-siqo-pay-coupon-search]').val('');
	jQuery('[data-siqo-coupon]').removeClass('is-applied').attr('aria-pressed', 'false')
		.find('.siqo-pay-coupon-action').text('Aggiungi');
	SIQO_refresh_pay_discounts();
	setTimeout(function () {
		jQuery('.fot_pay_search_customer .focatsearchall').each(function () {
			this.style.setProperty('width', '100%', 'important');
		});
	}, 50);
}

function SIQO_reset_pay_discounts() {
	jQuery('[data-siqo-pay-applied-list]').empty();
	jQuery('[data-siqo-pay-applied]').prop('hidden', true);
	jQuery('[data-siqo-pay-discount-line]').prop('hidden', true).text('');
	jQuery('[data-siqo-pay-coupon-message]').prop('hidden', true).text('');
	jQuery('[data-siqo-coupon]').removeClass('is-applied').attr('aria-pressed', 'false')
		.find('.siqo-pay-coupon-action').text('Aggiungi');
}

/*
 * Strumenti di pagamento: il pannello mostra una riga per ogni strumento e
 * il residuo si aggiorna a ogni modifica. Il server ripete gli stessi
 * controlli: qui servono a non far partire un pagamento che verrebbe
 * comunque rifiutato, non a sostituirlo.
 */
function siqo_pay_parse_money(value) {
	var text = String(value == null ? '' : value).trim();
	if (text === '') {
		return NaN;
	}

	var negative = /^-/.test(text);
	text = text.replace(/[^\d.,]/g, '');
	if (text === '') {
		return NaN;
	}

	var lastComma = text.lastIndexOf(',');
	var lastDot = text.lastIndexOf('.');
	var decimalIndex = Math.max(lastComma, lastDot);
	var separators = (text.match(/[.,]/g) || []).length;
	var whole = text;
	var fraction = '';

	if (decimalIndex !== -1) {
		if (separators === 1) {
			// Un solo separatore: e' decimale, come fa il server.
			whole = text.slice(0, decimalIndex);
			fraction = text.slice(decimalIndex + 1);
		} else {
			// Piu' separatori: l'ultimo e' decimale, gli altri sono migliaia.
			whole = text.slice(0, decimalIndex).replace(/[.,]/g, '');
			fraction = text.slice(decimalIndex + 1).replace(/[.,]/g, '');
		}
	}

	if (whole === '' && fraction === '') {
		return NaN;
	}

	var number = parseFloat((whole === '' ? '0' : whole) + (fraction ? '.' + fraction : ''));
	if (isNaN(number)) {
		return NaN;
	}

	return negative ? -number : number;
}

function siqo_pay_panel_total() {
	var $total = jQuery('.fo_pay_total').first();
	var base   = $total.data('siqo-base-total');
	if ( 'number' === typeof base && ! isNaN( base ) ) {
		return base;
	}
	if ( 'string' === typeof base && '' !== base && ! isNaN( Number( base ) ) ) {
		return Number( base );
	}
	var text = jQuery.trim(String($total.text() || ''));
	if (!text) {
		return NaN;
	}
	// Tutto il numero, non solo la prima parte: "1.234,50€" non e' 1.234.
	var match = text.match(/-?\d[\d.,]*/);
	if (!match) {
		return NaN;
	}
	return siqo_pay_parse_money(match[0]);
}

function siqo_pay_money(value) {
	var symbol = jQuery('.fo_woo_symb').text() || '';
	var amount = Math.abs(value) < 0.005 ? '0.00' : value.toFixed(2);
	return amount + symbol;
}

/**
 * C'è già un pagamento parziale? In quel caso il pulsante "Registra incasso"
 * non deve incassare di nuovo tutto il conto.
 */
function siqo_pay_has_partial() {
	var state = window.siqoPayState;
	return !!( state && Number( state.paid ) > 0.001 && ! state.closed );
}

function siqo_pay_full_pay_blocked() {
	return siqo_pay_has_partial() || !! window.siqoPayHasSplit;
}

function siqo_tender_parse_amount(value) {
	var text = String(value == null ? '' : value).trim();
	if (text === '') {
		return 0;
	}
	return siqo_pay_parse_money(text);
}

/*
 * Stessa regola del server: differenza assoluta <= 0,01 dopo i centesimi.
 * Se cambia qui deve cambiare anche in siqo_normalize_tenders().
 */
function siqo_pay_tenders_square(total, sum) {
	return Math.abs(Math.round((total - sum) * 100) / 100) <= 0.01;
}

function siqo_pay_tender_mismatch_message(total, sum) {
	return 'Gli strumenti di pagamento sommano ' + siqo_pay_money(sum) + ' ma il conto è ' + siqo_pay_money(total) + '.';
}

/*
 * Avviso di pagamento: la ripartizione non e' stata registrata.
 *
 * Il pannello si chiude appena il pagamento riesce, quindi il solo testo
 * dentro il pannello non lo vedrebbe nessuno: oltre a scriverlo li' (per
 * quando lo si riapre) si mostra un avviso fisso nella pagina, chiudibile.
 */
function siqo_pay_show_warning(message) {
	var text = String(message || '').trim();
	if (!text) {
		return;
	}

	jQuery('[data-siqo-pay-warning]').text(text).prop('hidden', false);

	var $banner = jQuery('#siqo-pay-warning-banner');
	if (!$banner.length) {
		$banner = jQuery('<div id="siqo-pay-warning-banner" class="siqo-pay-warning-banner" role="alert"></div>')
			.appendTo('body');
	}
	$banner.empty();
	jQuery('<span class="siqo-pay-warning-text"></span>').text(text).appendTo($banner);
	jQuery('<button type="button" class="siqo-pay-warning-close" aria-label="Chiudi avviso">&times;</button>')
		.on('click', function () {
			jQuery('#siqo-pay-warning-banner').remove();
		})
		.appendTo($banner);
	$banner.show();
}

function siqo_pay_hide_warning() {
	jQuery('[data-siqo-pay-warning]').text('').prop('hidden', true);
	jQuery('#siqo-pay-warning-banner').remove();
}

function siqo_pay_collect_tenders() {
	var rows = [];
	jQuery('[data-siqo-pay-tenders] [data-siqo-tender-row]').each(function () {
		var $row = jQuery(this);
		var type = String($row.find('[data-siqo-tender-type]').val() || '');
		var raw = jQuery.trim(String($row.find('[data-siqo-tender-amount]').val() || ''));
		if (type === '' && raw === '') {
			return;
		}
		var amount = siqo_tender_parse_amount(raw);
		rows.push({
			type: type,
			amount: isNaN(amount) ? raw : amount,
			note: ''
		});
	});
	return rows;
}

function SIQO_pay_tenders_refresh() {
	var $block = jQuery('[data-siqo-pay-tenders]').first();
	if (!$block.length) {
		return;
	}

	var total = siqo_pay_panel_total();
	var sum = 0;
	var invalid = false;
	var empty = true;

	$block.find('[data-siqo-tender-row]').each(function () {
		var $row = jQuery(this);
		var type = String($row.find('[data-siqo-tender-type]').val() || '');
		var raw = jQuery.trim(String($row.find('[data-siqo-tender-amount]').val() || ''));
		if (type === '' && raw === '') {
			return;
		}
		empty = false;
		var amount = siqo_tender_parse_amount(raw);
		if (isNaN(amount) || amount < 0) {
			invalid = true;
			return;
		}
		sum += amount;
	});

	var $residual = $block.find('[data-siqo-tenders-residual]').first();
	var $button = jQuery('.FO_flash_tab_order_pay_container .fo_pay_table_button');
	$residual.removeClass('is-square is-off');

	if (isNaN(total)) {
		$residual.text('');
		if (siqo_pay_full_pay_blocked()) {
		$button.prop('disabled', true).attr('title', window.siqoPayHasSplit ? 'Ci sono conti separati: incassa i singoli conti.' : 'Ci sono pagamenti parziali: incassa il residuo dalla scheda Dividi conto.');
	} else {
		$button.prop('disabled', false).removeAttr('title');
	}
		return;
	}

	var rounded = Math.round((total - sum) * 100) / 100;

	if (invalid) {
		$residual.addClass('is-off').text('Importo non valido');
		$button.prop('disabled', true).attr('title', 'Controlla gli importi degli strumenti di pagamento.');
		return;
	}

	if (empty && Math.abs(total) < 0.005) {
		$residual.addClass('is-square').text('Quadra');
		if (siqo_pay_full_pay_blocked()) {
		$button.prop('disabled', true).attr('title', window.siqoPayHasSplit ? 'Ci sono conti separati: incassa i singoli conti.' : 'Ci sono pagamenti parziali: incassa il residuo dalla scheda Dividi conto.');
	} else {
		$button.prop('disabled', false).removeAttr('title');
	}
		return;
	}

	if (empty) {
		$residual.addClass('is-off').text('Residuo ' + siqo_pay_money(total));
		$button.prop('disabled', true).attr('title', siqo_pay_tender_mismatch_message(total, sum));
		return;
	}

	if (siqo_pay_tenders_square(total, sum)) {
		$residual.addClass('is-square').text('Quadra');
		if (siqo_pay_full_pay_blocked()) {
		$button.prop('disabled', true).attr('title', window.siqoPayHasSplit ? 'Ci sono conti separati: incassa i singoli conti.' : 'Ci sono pagamenti parziali: incassa il residuo dalla scheda Dividi conto.');
	} else {
		$button.prop('disabled', false).removeAttr('title');
	}
		return;
	}

	$residual.addClass('is-off').text('Residuo ' + siqo_pay_money(rounded));
	$button.prop('disabled', true).attr('title', siqo_pay_tender_mismatch_message(total, sum));
}

/*
 * Riporta il blocco allo stato iniziale, per il tavolo che si sta aprendo.
 *
 * Il pannello e' uno solo per la pagina: senza questo reset, la
 * ripartizione e la casella fiscale del tavolo precedente resterebbero
 * attive. Lo stato iniziale arriva dal server (`data-siqo-default-state`),
 * cosi' righe e casella hanno una sola definizione.
 */
function SIQO_pay_tenders_reset(tableId, keepWarning) {
	var $block = jQuery('[data-siqo-pay-tenders]').first();
	if (!$block.length) {
		return;
	}

	var state = null;
	var raw = String($block.attr('data-siqo-default-state') || '');
	if (raw) {
		try {
			state = JSON.parse(raw);
		} catch (e) {
			state = null;
		}
	}

	var rows = (state && Array.isArray(state.tenders) && state.tenders.length)
		? state.tenders
		: [{ type: 'elettronico', amount: '' }];
	var emitDefault = !(state && state.emit_fiscal === false);

	var $list = $block.find('[data-siqo-tender-list]').first();
	var $first = $list.find('[data-siqo-tender-row]').first();
	var $prototype = $first.length ? $first.clone() : jQuery('<div class="siqo-pay-tender-row" data-siqo-tender-row></div>');

	$list.empty();
	jQuery.each(rows, function (index, row) {
		var $row = $prototype.clone();
		$row.find('[data-siqo-tender-type]').val(row && row.type ? row.type : 'elettronico');
		$row.find('[data-siqo-tender-amount]').val(row && row.amount != null ? row.amount : '');
		$list.append($row);
	});

	$block.find('[data-siqo-emit-fiscal]').prop('checked', emitDefault);
	$block.attr('data-siqo-table-id', tableId == null ? '' : String(tableId));

	if (!keepWarning) {
		siqo_pay_hide_warning();
	}

	SIQO_pay_tenders_refresh();
}

function SIQO_pay_tenders_reset_total(total) {
	var $rows = jQuery('[data-siqo-pay-tenders] [data-siqo-tender-row]');
	if ($rows.length === 1) {
		var $amount = $rows.eq(0).find('[data-siqo-tender-amount]');
		if (jQuery.trim(String($amount.val() || '')) === '' && !isNaN(total)) {
			$amount.val(total.toFixed(2));
		}
	}
	SIQO_pay_tenders_refresh();
}

function SIQO_pay_tenders_check() {
	var $block = jQuery('[data-siqo-pay-tenders]');
	if (!$block.length) {
		return true;
	}

	var total = siqo_pay_panel_total();
	if (isNaN(total)) {
		return true;
	}

	var sum = 0;
	var invalid = false;
	jQuery.each(siqo_pay_collect_tenders(), function (index, row) {
		var amount = typeof row.amount === 'number' ? row.amount : siqo_tender_parse_amount(row.amount);
		if (isNaN(amount) || amount < 0) {
			invalid = true;
			return;
		}
		sum += amount;
	});

	if (invalid) {
		window.alert('Controlla gli importi degli strumenti di pagamento.');
		return false;
	}

	if (siqo_pay_tenders_square(total, sum)) {
		return true;
	}

	window.alert(siqo_pay_tender_mismatch_message(total, sum));
	return false;
}

function siqo_pay_tender_add_row(type, amount) {
	var $list = jQuery('[data-siqo-tender-list]').first();
	var $first = $list.find('[data-siqo-tender-row]').first();
	if (!$first.length) {
		return;
	}

	var $row = $first.clone();
	$row.find('[data-siqo-tender-amount]').val(amount == null ? '' : amount);
	if (type) {
		$row.find('[data-siqo-tender-type]').val(type);
	}
	$list.append($row);
	SIQO_pay_tenders_refresh();
}

jQuery(document)
	.off('input.siqoPayTender', '[data-siqo-tender-amount]')
	.on('input.siqoPayTender', '[data-siqo-tender-amount]', function () {
		SIQO_pay_tenders_refresh();
	})
	.off('change.siqoPayTender', '[data-siqo-tender-type]')
	.on('change.siqoPayTender', '[data-siqo-tender-type]', function () {
		SIQO_pay_tenders_refresh();
	})
	.off('click.siqoPayTenderAdd', '[data-siqo-tender-add]')
	.on('click.siqoPayTenderAdd', '[data-siqo-tender-add]', function (event) {
		event.preventDefault();
		var $rows = jQuery('[data-siqo-pay-tenders] [data-siqo-tender-row]');
		var used = {};
		$rows.each(function () {
			used[String(jQuery(this).find('[data-siqo-tender-type]').val() || '')] = true;
		});
		var next = '';
		jQuery.each(['carta', 'contante', 'ticket', 'elettronico'], function (index, code) {
			if (!used[code]) {
				next = code;
				return false;
			}
		});
		siqo_pay_tender_add_row(next, '');
	})
	.off('click.siqoPayTenderRemove', '[data-siqo-tender-remove]')
	.on('click.siqoPayTenderRemove', '[data-siqo-tender-remove]', function (event) {
		event.preventDefault();
		var $rows = jQuery('[data-siqo-pay-tenders] [data-siqo-tender-row]');
		if ($rows.length <= 1) {
			$rows.find('[data-siqo-tender-amount]').val('');
		} else {
			jQuery(this).closest('[data-siqo-tender-row]').remove();
		}
		SIQO_pay_tenders_refresh();
	});

jQuery(document)
	.off('click.siqoPayCoupon', '[data-siqo-coupon]')
	.on('click.siqoPayCoupon', '[data-siqo-coupon]', function (event) {
		event.preventDefault();
		if (jQuery(this).hasClass('is-applied')) {
			siqo_pay_remove_coupon(jQuery(this).attr('data-code'));
			return;
		}
		siqo_pay_add_coupon(this);
	})
	.off('click.siqoPayCouponRemove', '[data-siqo-remove-coupon]')
	.on('click.siqoPayCouponRemove', '[data-siqo-remove-coupon]', function (event) {
		event.preventDefault();
		siqo_pay_remove_coupon(jQuery(this).attr('data-siqo-remove-coupon'));
	})
	.off('input.siqoPayCouponSearch', '[data-siqo-pay-coupon-search]')
	.on('input.siqoPayCouponSearch', '[data-siqo-pay-coupon-search]', function () {
		siqo_pay_filter_coupons();
	})
	.off('input.siqoPayCouponSearchKeyup', '[data-siqo-pay-coupon-search]')
	.on('keyup.siqoPayCouponSearchKeyup', '[data-siqo-pay-coupon-search]', function () {
		siqo_pay_filter_coupons();
	});

function SIQO_order_tab_pay_ajax(){
	// jQuery('.FO_flash_tab_order_pay_container .FOloadingCardPublic').show();
	// jQuery('.fo_table_cell[fo_tableid="'+jQuery('input[name="table_ID"]').val()+'"]').attr('onclick','return false;');
	
	// var table = jQuery('.fo_pay_ajax_container'); 
	// var item; 
	// var foserial = jQuery(table).find('input, textarea').serializeArray(); 
	// var foserialmap = foserial.map(({ name, value }) => ({ [name]: value })); 
	// foserialmap = foserial.map(item => {
	// 	var container = {};
	// 	container[item.name] = item.value;
	// 	return container;
	// });
	// console.log(foserialmap);
	// console.log(window);
	// console.log(' order submitted sucessfully !!! ');
	// SIQO_pay_tab_Card_hide();
	// SIQO_tab_Card_hide();
	// jQuery('.FO_flash_tab_order_pay_container .FOloadingCardPublic').hide();
	// jQuery(".FOloadingCardPublicMain").fadeOut(200);

// jQuery('.FO_table_grid [fo_tableid="'+jQuery('input[name="table_ID"]').val()+'"] .FOloadingTable').show();
// jQuery('.fo_table_cell[fo_tableid="'+jQuery('input[name="table_ID"]').val()+'"]').attr('onclick','return false;');

// jQuery('.fo_column_story .fo_title_all[fotableid="'+jQuery('input[name="table_ID"]').val()+'"]')
// 		.after('<div class="fo_button fo_story fo_order_table_story" fotableid="'+jQuery('input[name="table_ID"]').val()+'" fo_status="Loading" > Loading </div>');

// var Ghost = jQuery('.fo_column_riepilogo .fo_tab_prod').clone();
// 	// Ghost.attr('onclick','');
// 	jQuery('.fo_ghost_draft').append('<div fotableid="'+jQuery('input[name="table_ID"]').val()+'" index="'+jQuery('.fo_tab_prod_ghost_draft_index').text()+'" fo_status="Loading"></div>');
// 	jQuery('.fo_ghost_draft [fotableid="'+jQuery('input[name="table_ID"]').val()+'"][index="'+jQuery('.fo_tab_prod_ghost_draft_index').text()+'"]').append( Ghost );
// 	jQuery('.fo_tab_prod_ghost_draft_index').text( parseInt(jQuery('.fo_tab_prod_ghost_draft_index').text()) +1 );

	// jQuery.ajax({
	// 	type: 'POST',
	// 	url: siqo_ajax_view_orders_vars.ajaxurl,
	// 	data: {
	// 	    action: 'SIQO_flash_tab_pay_ajax',
	// 	    nonce: siqo_ajax_view_orders_vars.nonce,
	// 	    table_name_cpt: jQuery('input[name="table_name_cpt"]').val(),
	// 	    order_note: jQuery('textarea[name="order_note"]').val(),
	// 	    table_id: jQuery('input[name="table_ID"]').val(),
	// 	    foserial: foserial,
	// 	    foserialmap: foserialmap,
	// 	    // order_id: ,
	// 	},
	// 	success: function (response) {
	// 		console.log(response);
	// 			// jQuery('.SIQO_order_list_summary').empty();
	// 		// jQuery('.FO_table_grid [fo_tableid="'+response.table_id+'"]').css('backgroundColor','var(--fo-tab-2)');
	// 		// jQuery('.FO_table_grid').removeClass('fo_tab_prod_last_modify');
	// 		// // jQuery('.FO_table_grid [fo_tableid="'+response.table_id+'"]').addClass('fo_tab_prod_last_modify');

	// 		// jQuery('.FO_table_grid [fo_tableid="'+response.table_id+'"]').find('.fo_status_string')
	// 		// 	.text(jQuery('#fo_tab_table_status_close_text').text());
	// 		// 	jQuery('.FO_flash_tab_order_container').find('.FOloadingCardPublic').fadeOut();

	// 		// jQuery('.fo_column_story .fo_story').remove();
	// 		// jQuery('.fo_column_riepilogo .fo_tab_prod').remove();

	// 		// fo_change_order_status();
	// 		SIQO_tab_clear_table(true, false);
	// 	// jQuery('.fo_table_cell[fo_tableid="'+response.table_id+'"]').attr('onclick','SIQO_tab_Card_show(this)');
	// 	// jQuery('.FO_table_grid [fo_tableid="'+response.table_id+'"]').attr('fotable_status','0');
	// 	// jQuery('.FO_table_grid [fo_tableid="'+response.table_id+'"] .FOloadingTable').hide();
	// 		// return;
	// 	}
	// });

	// console.log(' order submitted sucessfully 2 !!! ');
	if (!SIQO_pay_tenders_check()) {
		return;
	}
	SIQO_order_tab_ajax('.fo_pay_ajax_container', 'SIQO_flash_tab_pay_ajax');
	// SIQO_tab_clear_table(true, false);
}





function siqo_change_order_status( order_id = '', status = '' ){
	if (order_id != '') {
		if (status == '') {status = 'completed'}
		jQuery.ajax({
		    type: 'POST',
		    url: ( typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url( siqo_ajax_view_orders_vars.ajaxurl ) : siqo_ajax_view_orders_vars.ajaxurl ),
		    data: {
		        action: 'SIQO_ajax_change_order_status',
		        nonce: jQuery('#_siqononce_insert_post_ajax_nonce').val(),
		        order_id: order_id,
		        status: status
		    },
		    success: function(response) {
		        console.log(' ...ajax-response... ');
		        console.log(response);
			}
		});
	}
}



function SIQO_theme_header(){
	return jQuery('header').not('.siqo-app-header');
}


function SIQO_theme_footer(){
	return jQuery('footer').not('.siqo-story-foot');
}


function SIQO_set_theme_chrome( visible ){
	SIQO_theme_header().css('display', visible ? '' : 'none');
	SIQO_theme_footer().css('display', visible ? '' : 'none');
}

var SIQO_theme_chrome_snapshot = null;

function SIQO_capture_theme_chrome(){
	if ( SIQO_theme_chrome_snapshot !== null ) { return; }
	SIQO_theme_chrome_snapshot = [];
	jQuery('header, footer').not('.siqo-app-header').not('.siqo-story-foot').each(function(){
		SIQO_theme_chrome_snapshot.push({ el: this, display: this.style.display });
	});
}

function SIQO_restore_theme_chrome(){
	if ( SIQO_theme_chrome_snapshot === null ) {
		SIQO_set_theme_chrome( true );
		return;
	}
	jQuery.each( SIQO_theme_chrome_snapshot, function( i, entry ){
		if ( entry.el && document.contains( entry.el ) ) {
			entry.el.style.display = entry.display;
		}
	});
	SIQO_theme_chrome_snapshot = null;
}


function SIQO_toggle_header_footer( check = false ){
	if (check) {
		if (jQuery('.SIQO_toggle_header_footer').val() == 'true') {
			jQuery('.SIQO_toggle_header_footer').val('false');
		} else{
			jQuery('.SIQO_toggle_header_footer').val('true');
		}
	}
	if ( jQuery('.SIQO_toggle_header_footer').val() == 'true') {
		SIQO_set_theme_chrome( SIQO_theme_header().css('display') === 'none' );
	} else{
		SIQO_set_theme_chrome( false );
	}
}









function SIQO_toggle_inner_checkbox(input){
	if ( jQuery(input).find('input[type="checkbox"]').is(":checked") ) {
		jQuery(input).find('input[type="checkbox"]').prop('checked', false);
	} else{
		jQuery(input).find('input[type="checkbox"]').prop('checked', true);
	}
}
function SIQO_toggle_inverted_checkbox(input){
	if ( jQuery(input).is(":checked") ) {
		jQuery(input).prop('checked', false);
	} else{
		jQuery(input).prop('checked', true);
	}
}
function SIQO_customer_pay(input){
	/*
	 * Classe invece di slideUp/slideDown: jQuery ripristina `display:block`
	 * inline, che sovrascriveva il grid/flex del pannello. Con la classe lo
	 * stato è deterministico e il blocco "Nuovo cliente" sparisce davvero.
	 */
	if ( jQuery(input).is(":checked") ) {
		jQuery('.fot_pay_new_customer').css('display', '').addClass('siqo-pay-hidden');
		jQuery('.fot_pay_search_customer').css('display', '').removeClass('siqo-pay-hidden');
	} else {
		jQuery('.fot_pay_new_customer').css('display', '').removeClass('siqo-pay-hidden');
		jQuery('.fot_pay_search_customer').css('display', '').addClass('siqo-pay-hidden');
	}
}









function SIQO_catering_show(){
	SIQO_toggle_header_footer();
	SIQO_set_theme_chrome( false );

	jQuery('.SIQOP_tab_catering_fixed_window').show();
}

function SIQO_catering_hide(){
	SIQO_toggle_header_footer();

	jQuery('.SIQOP_tab_catering_fixed_window').hide();

	jQuery('input[name="fo_catering_id"]').val('');
	jQuery('input[name="fo_tab_catering_title"]').val('');
	jQuery('textarea[name="fo_tab_catering_desc"]').val('');
	jQuery('input[name="fo_delivery_date"]').val('');
	jQuery('select[name="fo_catering_status"]').val('');

	jQuery('input[name="fo_catering_type"]').val('');
}

function siqo_catering_modify( input ){
	jQuery('strong.SIQOP_tab_catering_title').text(jQuery('strong.SIQOP_tab_catering_title').attr('modify'));

	jQuery('input[name="fo_catering_id"]').val(jQuery(input).attr('fo_catering_id'));

	jQuery('input[name="fo_tab_catering_title"]').val(jQuery(input).find('.fo_catering_name').text().replace(/^\s+|\s+$/gm,''));
	jQuery('textarea[name="fo_tab_catering_desc"]').val(jQuery(input).find('.fo_catering_desc').text().replace(/^\s+|\s+$/gm,''));
	jQuery('input[name="fo_delivery_date"]').val(jQuery(input).find('.fo_catering_date').attr('fo_date'));
	jQuery('select[name="fo_catering_status"]').val(jQuery(input).find('.fo_catering_status').attr('fo_status'));
	jQuery('input[name="fo_catering_type"]').val('update');
	SIQO_catering_show();
}


function SIQO_catering_save( def_confirm = false ){
	var title = jQuery('input[name="fo_tab_catering_title"]').val();
	var date = jQuery('input[name="fo_delivery_date"]').val();
	if ( title == '' || date == '' ) {
		SIQO_alert('', jQuery('#fo_tab_create_catering_error_text').text() );
		return false;
	}
	if ( def_confirm == false ) {
		if ( jQuery('input[name="fo_catering_type"]').val() == 'update' ) {
			var text = jQuery('#fo_tab_refresh_catering_text').text();
		} else{
			var text = jQuery('#fo_tab_create_catering_text').text();
		}
		
		SIQO_confirm('SIQO_catering_save( true )', text + '</br> 	"' + title + '" ?' );
		return false;
	}
	// jQuery('.fo_table_cell[fo_tableid="'+jQuery('input[name="table_ID"]').val()+'"]').attr('onclick','return false;');
	jQuery(".FOloadingCardPublicMain").show();
	// jQuery('.FO_table_grid [fo_tableid="'+jQuery('input[name="table_ID"]').val()+'"] .FOloadingTable').show();
	jQuery.ajax({
		type: 'POST',
		url: ( typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url( siqo_ajax_view_orders_vars.ajaxurl ) : siqo_ajax_view_orders_vars.ajaxurl ),
		data: {
		    action: 'SIQO_insert_post_ajax',
		    nonce: siqo_ajax_view_orders_vars.nonce,
		    cpt: 'catering',
		    title: jQuery('input[name="fo_tab_catering_title"]').val(),
		    content: jQuery('textarea[name="fo_tab_catering_desc"]').val(),
		    fo_delivery_date: jQuery('input[name="fo_delivery_date"]').val(),
		    fo_catering_status: jQuery('select[name="fo_catering_status"]').val(),
		    post_id: jQuery('input[name="fo_catering_id"]').val(),
		    _siqononce_insert_post_ajax_nonce: jQuery('input[name="_siqononce_insert_post_ajax_nonce"]').val(),
		},
		success: function (response) {
			console.log(response);
			SIQO_catering_hide();
			javascript:history.go(0);
			return;
		}
	});

}
function SIQO_catering_delete( input_id, def_confirm = false ){
	if ( def_confirm == false ) {
		var title = jQuery('input[name="fo_tab_catering_title"]').text();
		var text = jQuery('#fo_tab_create_catering_delete_text').text();
		SIQO_confirm('SIQO_catering_delete('+ input_id +', true )', text + '</br> 	"' + title + '" ?' );
		return false;
	}
	jQuery(".FOloadingCardPublicMain").show();

	jQuery.ajax({
		type: 'POST',
		url: ( typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url( siqo_ajax_view_orders_vars.ajaxurl ) : siqo_ajax_view_orders_vars.ajaxurl ),
		data: {
		    action: 'SIQO_trash_post_ajax',
		    nonce: siqo_ajax_view_orders_vars.nonce,
		    cpt: 'catering',
		    delete_id: input_id,
		     _siqononce_insert_post_ajax_nonce: jQuery('input[name="_siqononce_insert_post_ajax_nonce"]').val(),
		},
		success: function (response) {
			console.log(response);
			SIQO_catering_hide();
			javascript:history.go(0);
			return;
		}
	});

}


function SIQO_settings_show(){
	SIQO_toggle_header_footer();
	SIQO_set_theme_chrome( false );
	jQuery('#SIQO_active_settings').animate({
		right: '0px',
	}, 300);
	jQuery('.fo_setting_show').fadeIn();
	setTimeout(function() {
		jQuery('#SIQO_active_settings').addClass('setting_is_show');
	}, 1000);
}

function SIQO_statistics_show(){
	SIQO_toggle_header_footer();
	SIQO_set_theme_chrome( false );

	fo_stat_filter_table();
	jQuery('.fo_stat_container').slideDown();
	jQuery('.fo_statistic_show').fadeIn();
	

	setTimeout(function() {
		jQuery('.fo_stat_container').addClass('setting_is_show');
	}, 1000);
}

function SIQO_statistics_hide(){
	SIQO_toggle_header_footer();

	jQuery('.fo_stat_container').removeClass('setting_is_show');
	jQuery('.fo_stat_container').slideUp();
	jQuery('.fo_statistic_show').fadeOut();
}

function SIQO_settings_hide(){
	var str
	if ( window.screen.width < 1100 ) {
		str = '-100%';
	} else{ str = '-50%'; }
	jQuery('#SIQO_active_settings').animate({
		right: str,
	}, 300);
	jQuery('.fo_setting_show').fadeOut();
	jQuery('#SIQO_active_settings').removeClass('setting_is_show');
	SIQO_toggle_header_footer();
}



/*
 * Toggle dei pannelli laterali del pannello ordine.
 *
 * `style.display` con priorità important: le colonne hanno `display: flex
 * !important` nel CSS, quindi jQuery.hide()/show() (che scrivono uno stile
 * senza priorità) venivano ignorati e il bottone sembrava bloccato — succedeva
 * nella fascia 1000–1100px, dove il CSS legacy mostra il bottone ma il layout a
 * tre colonne tiene la colonna sempre visibile.
 */
function siqo_toggle_panel_column( selector ) {
	var el = document.querySelector( selector );
	if ( ! el ) {
		return;
	}
	var isHidden = el.style.display === 'none' || getComputedStyle( el ).display === 'none';
	el.style.setProperty( 'display', isHidden ? 'flex' : 'none', 'important' );
	el.setAttribute( 'fo_show', isHidden ? 'show' : 'hide' );
}

function SIQO_tab_show_keyboard_button(){
	siqo_toggle_panel_column( '.fo_tab_col_3' );
}

function SIQO_tab_show_variation_button(){
	siqo_toggle_panel_column( '.fo_tab_col_2' );
}

















function SIQO_list_view_sel(input){
	jQuery('.foProdCard').attr('foview',jQuery(input).val());
}

function SIQO_document_config(){
	if (typeof siqo_documents_vars !== 'undefined') {
		return siqo_documents_vars;
	}
	return {
		ajaxurl: (typeof siqo_ajax_vars !== 'undefined') ? siqo_ajax_vars.ajaxurl : '',
		nonce: ''
	};
}

function SIQO_open_document_window(){
	var win = window.open('', '_blank', 'width=440,height=760');
	if (!win) {
		return null;
	}
	win.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Documento</title><style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:#f6f3ee;color:#2d2a26;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;box-sizing:border-box}.box{background:#fff;border-radius:14px;padding:24px;box-shadow:0 18px 50px rgba(45,42,38,.12);max-width:340px;text-align:center;font-size:14px;line-height:1.5}.error{color:#a6462f}</style></head><body><div class="box" id="siqo-document-message">Preparazione documento…</div></body></html>');
	win.document.close();
	return win;
}

function SIQO_document_message(win, message, is_error){
	if (!win || win.closed) {
		return;
	}
	win.document.open();
	win.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Documento</title><style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:#f6f3ee;color:#2d2a26;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;box-sizing:border-box}.box{background:#fff;border-radius:14px;padding:24px;box-shadow:0 18px 50px rgba(45,42,38,.12);max-width:340px;text-align:center;font-size:14px;line-height:1.5}.error{color:#a6462f}</style></head><body><div class="box' + (is_error ? ' error' : '') + '" id="siqo-document-message"></div></body></html>');
	win.document.close();
	win.document.getElementById('siqo-document-message').textContent = message;
}

function SIQO_request_document(payload){
	var cfg = SIQO_document_config();
	if (!cfg.ajaxurl || !cfg.nonce) {
		window.alert('Configurazione stampa non disponibile. Ricarica la pagina.');
		return;
	}

	var win = SIQO_open_document_window();
	var data = jQuery.extend({
		action: 'siqo_print_document',
		nonce: cfg.nonce
	}, payload || {});

	jQuery.post(cfg.ajaxurl, data).done(function(response){
		if (!response || !response.success || !response.data) {
			SIQO_document_message(win, (response && response.data && response.data.message) ? response.data.message : 'Impossibile preparare il documento.', true);
			return;
		}

		if (response.data.queued) {
			SIQO_document_message(win, response.data.message || 'Documento inviato in stampa.', false);
			window.setTimeout(function(){ if (win && !win.closed) { win.close(); } }, 1400);
			return;
		}

		if (!response.data.html) {
			SIQO_document_message(win, 'Documento vuoto.', true);
			return;
		}

		if (!win || win.closed) {
			win = window.open('', '_blank', 'width=440,height=760');
		}
		if (!win) {
			window.alert('Abilita i popup per stampare il documento.');
			return;
		}

		win.document.open();
		win.document.write(response.data.html);
		win.document.close();
		win.focus();
		window.setTimeout(function(){
			if (win && !win.closed) {
				win.print();
			}
		}, 450);
	}).fail(function(xhr){
		var message = 'Errore di comunicazione con il server.';
		if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
			message = xhr.responseJSON.data.message;
		}
		SIQO_document_message(win, message, true);
	});
}

function SIQO_print_receipt(order_id){
	if (!order_id) {
		return;
	}
	SIQO_request_document({
		type: 'receipt',
		order_id: order_id
	});
}

function SIQO_print_receipts(btn){
	var table = jQuery('input[name="table_ID"]').val() || '';
	if (!table) {
		table = jQuery(btn).closest('[fotableid]').attr('fotableid') || '';
	}
	if (!table) {
		table = jQuery('.fo_pay_ajax_container').closest('[fotableid]').attr('fotableid') || '';
	}

	var ids = [];
	var seen = {};
	var push_id = function(value){
		value = String(value || '').replace(/[^0-9]/g, '');
		if (value && !seen[value]) {
			seen[value] = true;
			ids.push(value);
		}
	};

	if (table) {
		jQuery('.fo_order_table_story[fotableid="' + table + '"]').each(function(){
			push_id(jQuery(this).attr('fo_order_id'));
		});
	}

	if (!ids.length) {
		jQuery(btn).closest('.fo_tool_story').find('[fo_order_id]').each(function(){
			push_id(jQuery(this).attr('fo_order_id'));
		});
	}

	if (!ids.length) {
		jQuery('.fo_pay_ajax_container .fo_list_final_order input').each(function(){
			push_id(jQuery(this).val());
		});
	}

	if (!ids.length && !table) {
		window.alert('Nessun ordine da stampare per questo tavolo.');
		return;
	}

	SIQO_request_document({
		type: 'preconto',
		table_id: table,
		order_ids: ids,
		table_name: jQuery('input[name="table_name_cpt"]').val() || ''
	});
}




/* ---------- sposta tavolo ---------- */
document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-siqo-move-submit]');
    if (!button) {
        return;
    }

    var block = button.closest('[data-siqo-table-move]');
    var select = block ? block.querySelector('[data-siqo-move-target]') : null;
    var status = block ? block.querySelector('[data-siqo-move-status]') : null;
    var tableInput = document.querySelector('input[name="table_ID"]');
    var tableId = tableInput ? tableInput.value : '';

    if (!block || !select || !select.value || !tableId) {
        if (status) {
            status.textContent = 'Scegli il tavolo di destinazione.';
        }
        return;
    }

    var vars = window.siqo_ajax_view_orders_vars || {};
    var ajaxUrl = vars.ajaxurl || window.ajaxurl || '';
    ajaxUrl = typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url(ajaxUrl) : ajaxUrl;
    if (!ajaxUrl) {
        if (status) {
            status.textContent = 'Ricarica la pagina e riprova.';
        }
        return;
    }

    button.disabled = true;
    if (status) {
        status.textContent = 'Spostamento…';
    }

    jQuery.ajax({
        type: 'POST',
        url: ajaxUrl,
        dataType: 'json',
        data: {
            action: 'siqo_table_move',
            nonce: block.getAttribute('data-nonce') || '',
            table_id: tableId,
            target_id: select.value
        },
        success: function (response) {
            if (!response || !response.success) {
                button.disabled = false;
                if (status) {
                    status.textContent = response && response.data && response.data.message ? response.data.message : 'Errore di comunicazione.';
                }
                return;
            }
            if (status) {
                status.textContent = 'Tavolo spostato. Ricarico…';
            }
            window.location.reload();
        },
        error: function (xhr) {
            button.disabled = false;
            if (status) {
                var data = xhr && xhr.responseJSON && xhr.responseJSON.data ? xhr.responseJSON.data : null;
                status.textContent = data && data.message ? data.message : 'Errore di comunicazione.';
            }
        }
    });
});

/* ---------- sposta tavolo: stesso origin ---------- */
function siqo_move_ajax_url(url) {
    if (!url) {
        return url;
    }
    try {
        var parsed = new URL(url, window.location.href);
        if (parsed.origin === window.location.origin) {
            return url;
        }
        return window.location.origin + parsed.pathname + parsed.search;
    } catch (error) {
        return url;
    }
}

/* ---------- unisci tavolo ---------- */
document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-siqo-merge-submit]');
    if (!button) {
        return;
    }

    var block = button.closest('[data-siqo-table-merge]');
    var select = block ? block.querySelector('[data-siqo-merge-target]') : null;
    var status = block ? block.querySelector('[data-siqo-merge-status]') : null;
    var tableInput = document.querySelector('input[name="table_ID"]');
    var nameInput = document.querySelector('input[name="table_name_cpt"]');
    var tableId = tableInput ? tableInput.value : '';
    var sourceId = select ? select.value : '';
    var sourceLabel = select && select.selectedIndex >= 0 ? select.options[select.selectedIndex].text : '';
    var targetLabel = nameInput ? nameInput.value : '';

    if (!block || !select || !sourceId || !tableId) {
        if (status) {
            status.textContent = 'Scegli il tavolo da unire.';
        }
        return;
    }

    if (!window.confirm('Unire ' + sourceLabel + ' a ' + targetLabel + '? Il conto sarà unico e il tavolo secondario non sarà incassabile.')) {
        return;
    }

    var vars = window.siqo_ajax_view_orders_vars || {};
    var ajaxUrl = vars.ajaxurl || window.ajaxurl || '';
    ajaxUrl = typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url(ajaxUrl) : ajaxUrl;
    if (!ajaxUrl) {
        if (status) {
            status.textContent = 'Ricarica la pagina e riprova.';
        }
        return;
    }

    button.disabled = true;
    if (status) {
        status.textContent = 'Unione…';
    }

    jQuery.ajax({
        type: 'POST',
        url: ajaxUrl,
        dataType: 'json',
        data: {
            action: 'siqo_table_merge',
            nonce: block.getAttribute('data-nonce') || '',
            source_id: sourceId,
            target_id: tableId
        },
        success: function (response) {
            if (!response || !response.success) {
                button.disabled = false;
                if (status) {
                    status.textContent = response && response.data && response.data.message ? response.data.message : 'Errore di comunicazione.';
                }
                return;
            }
            if (status) {
                status.textContent = 'Tavoli uniti. Ricarico…';
            }
            window.location.reload();
        },
        error: function (xhr) {
            button.disabled = false;
            if (status) {
                var data = xhr && xhr.responseJSON && xhr.responseJSON.data ? xhr.responseJSON.data : null;
                status.textContent = data && data.message ? data.message : 'Errore di comunicazione.';
            }
        }
    });
});

/* ---------- unisci: non proporre il tavolo corrente ---------- */
document.addEventListener('click', function (event) {
    var card = event.target.closest('[fo_tableid]');
    if (!card) {
        return;
    }
    var currentId = card.getAttribute('fo_tableid');
    window.setTimeout(function () {
        var select = document.querySelector('[data-siqo-merge-target]');
        if (!select) {
            return;
        }
        var first = null;
        Array.prototype.forEach.call(select.options, function (option) {
            var isCurrent = option.value === currentId;
            option.disabled = isCurrent;
            option.hidden = isCurrent;
            if (!isCurrent && !first) {
                first = option;
            }
        });
        if ((!select.selectedOptions.length || select.selectedOptions[0].disabled) && first) {
            select.value = first.value;
        }
    }, 80);
});

/* ---------- dividi conto / pagamenti parziali ---------- */
function siqo_split_money(value) {
    var symbolEl = document.getElementById('FO_woo_currency_sym');
    var symbol = symbolEl ? symbolEl.textContent.trim() : '€';
    var number = Number(value || 0);
    return number.toFixed(2).replace('.', ',') + ' ' + symbol;
}

function siqo_split_check_label(state, checkId) {
    var id = Number(checkId || 0);
    if (!id) {
        return 'Senza dividere';
    }
    var checks = state && state.checks ? state.checks : [];
    for (var i = 0; i < checks.length; i += 1) {
        if (Number(checks[i].id) === id) {
            return checks[i].label;
        }
    }
    return 'Conto ' + id;
}

function siqo_split_fill_amount(amountEl, check) {
    if (!amountEl || !check || Number(check.remaining) <= 0) {
        return;
    }
    amountEl.value = Number(check.remaining).toFixed(2).replace('.', ',');
}

function siqo_split_render(block, state) {
    if (!block || !state) {
        return;
    }
    var totalEl = block.querySelector('[data-siqo-split-total]');
    var paidEl = block.querySelector('[data-siqo-split-paid]');
    var remainingEl = block.querySelector('[data-siqo-split-remaining]');
    var listEl = block.querySelector('[data-siqo-split-list]');
    var amountEl = block.querySelector('[data-siqo-split-amount]');
    var methodEl = block.querySelector('[data-siqo-split-method]');
    var checkEl = block.querySelector('[data-siqo-split-check]');
    var itemsEl = block.querySelector('[data-siqo-split-items]');
    var button = block.querySelector('[data-siqo-split-submit]');
    var assignButton = block.querySelector('[data-siqo-split-assign]');
    var closed = !!state.closed;
    var checks = state.checks || [];
    window.siqoPayHasSplit = checks.length > 1;

    if (totalEl) { totalEl.textContent = siqo_split_money(state.total); }
    if (paidEl) { paidEl.textContent = siqo_split_money(state.paid); }
    if (remainingEl) { remainingEl.textContent = siqo_split_money(state.remaining); }
    block.__siqoState = state;

    if (checkEl) {
        var previous = checkEl.value;
        checkEl.innerHTML = '<option value="0">Senza dividere</option>';
        var firstOpen = null;
        checks.forEach(function (check) {
            var option = document.createElement('option');
            option.value = check.id;
            option.textContent = check.label + ' · ' + siqo_split_money(check.remaining);
            option.disabled = Number(check.remaining) <= 0;
            checkEl.appendChild(option);
            if (!firstOpen && Number(check.remaining) > 0) {
                firstOpen = check;
            }
        });
        if (previous && checkEl.querySelector('option[value="' + previous + '"]')) {
            checkEl.value = previous;
        } else if (firstOpen) {
            checkEl.value = firstOpen.id;
        } else {
            checkEl.value = '0';
        }
        checkEl.disabled = closed;
        checkEl.onchange = function () {
            var selected = null;
            checks.forEach(function (check) {
                if (Number(check.id) === Number(checkEl.value)) {
                    selected = check;
                }
            });
            siqo_split_fill_amount(amountEl, selected);
        };
        if (amountEl && !amountEl.value) {
            var current = null;
            checks.forEach(function (check) {
                if (Number(check.id) === Number(checkEl.value)) {
                    current = check;
                }
            });
            siqo_split_fill_amount(amountEl, current);
        }
    }

    var cardsEl = block.querySelector('[data-siqo-split-cards]');
    if (cardsEl) {
        cardsEl.innerHTML = '';
        checks.forEach(function (check) {
            var card = document.createElement('button');
            card.type = 'button';
            card.className = 'siqo-split-card' + (Number(check.id) === Number(checkEl ? checkEl.value : 0) ? ' is-active' : '');
            card.setAttribute('data-siqo-split-card', check.id);

            var name = document.createElement('strong');
            name.textContent = check.label;
            card.appendChild(name);

            var customer = check.customer && check.customer.name ? check.customer.name : '';
            if (customer && customer !== check.label) {
                var customerEl = document.createElement('span');
                customerEl.className = 'siqo-split-card-customer';
                customerEl.textContent = customer;
                card.appendChild(customerEl);
            }

            var totals = document.createElement('span');
            totals.className = 'siqo-split-card-totals';
            totals.textContent = siqo_split_money(check.total) + ' · ' + (Number(check.remaining) > 0 ? 'restano ' + siqo_split_money(check.remaining) : 'pagato');
            card.appendChild(totals);

            card.addEventListener('click', function () {
                if (checkEl) {
                    checkEl.value = check.id;
                    checkEl.dispatchEvent(new Event('change'));
                }
                cardsEl.querySelectorAll('.siqo-split-card').forEach(function (node) {
                    node.classList.toggle('is-active', Number(node.getAttribute('data-siqo-split-card')) === Number(check.id));
                });
                siqo_split_fill_customer(block, check);
            });
            cardsEl.appendChild(card);
        });
    }

    siqo_split_render_rest(block, state);

    if (itemsEl) {
        itemsEl.innerHTML = '';
        var rendered = 0;
        checks.forEach(function (check) {
            (check.items || []).forEach(function (item) {
                if (Math.abs(Number(item.total)) < 0.005 && !String(item.name || '').trim()) {
                    return;
                }
                rendered += 1;
                var row = document.createElement('div');
                row.className = 'siqo-split-item';

                var label = document.createElement('label');
                if (item.kind === 'product' || item.kind === 'fee') {
                    var checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.setAttribute('data-siqo-item-id', item.item_id);
                    checkbox.disabled = closed;
                    label.appendChild(checkbox);
                }
                var text = document.createElement('span');
                text.textContent = (item.qty > 1 ? item.qty + '× ' : '') + item.name;
                label.appendChild(text);
                row.appendChild(label);

                var badge = document.createElement('span');
                badge.className = 'siqo-split-item-check';
                badge.textContent = check.label;
                row.appendChild(badge);

                if ((item.kind === 'product' || item.kind === 'fee') && item.item_id) {
                    var moveSelect = document.createElement('select');
                    moveSelect.className = 'siqo-split-item-move';
                    moveSelect.disabled = closed;
                    checks.forEach(function (targetCheck) {
                        var opt = document.createElement('option');
                        opt.value = targetCheck.id;
                        opt.textContent = targetCheck.label;
                        opt.selected = Number(targetCheck.id) === Number(check.id);
                        moveSelect.appendChild(opt);
                    });
                    moveSelect.addEventListener('change', function () {
                        siqo_split_move_item(block, item.item_id, moveSelect.value);
                    });
                    row.appendChild(moveSelect);
                }

                var total = document.createElement('span');
                total.className = 'siqo-split-item-total';
                total.textContent = siqo_split_money(item.total);
                row.appendChild(total);

                itemsEl.appendChild(row);
            });
        });
        if (!rendered) {
            itemsEl.innerHTML = '<p class="fo_pay_hint">Nessuna riga da dividere.</p>';
        }
    }

    if (listEl) {
        listEl.innerHTML = '';
        (state.payments || []).forEach(function (payment) {
            var li = document.createElement('li');
            var left = document.createElement('span');
            var method = document.createElement('span');
            method.className = 'siqo-split-method';
            method.textContent = siqo_split_check_label(state, payment.check_id);
            left.appendChild(method);
            left.appendChild(document.createTextNode(' · ' + (payment.label || payment.method || '')));
            if (payment.user) {
                left.appendChild(document.createTextNode(' · ' + payment.user));
            }
            var right = document.createElement('strong');
            right.textContent = siqo_split_money(payment.amount);
            li.appendChild(left);
            li.appendChild(right);
            listEl.appendChild(li);
        });
    }

    if (amountEl) { amountEl.disabled = closed; }
    if (methodEl) { methodEl.disabled = closed; }
    if (button) { button.disabled = closed; }
    if (assignButton) { assignButton.disabled = closed; }

    if (typeof SIQO_pay_tenders_refresh === 'function') {
        SIQO_pay_tenders_refresh();
    }
}

function siqo_split_fill_customer(block, check) {
    if (!block || !check) {
        return;
    }
    var select = block.querySelector('[data-siqo-check-customer-select]');
    var name   = block.querySelector('[data-siqo-check-customer-name]');
    var customer = check.customer || {};
    if (select) {
        select.value = customer.user_id ? String(customer.user_id) : '0';
    }
    if (name) {
        name.value = customer.guest ? (customer.name || '') : '';
    }
}

function siqo_split_render_rest(block, state) {
    var source    = block.querySelector('[data-siqo-rest-source]');
    var targetsEl = block.querySelector('[data-siqo-rest-targets]');
    if (!source || !targetsEl) {
        return;
    }
    var checks = state.checks || [];
    var previous = source.value;
    source.innerHTML = '';
    checks.forEach(function (check) {
        if (Number(check.total) <= 0) {
            return;
        }
        var option = document.createElement('option');
        option.value = check.id;
        option.textContent = check.label + ' · ' + siqo_split_money(check.total);
        source.appendChild(option);
    });
    if (previous && source.querySelector('option[value="' + previous + '"]')) {
        source.value = previous;
    } else if (source.options.length) {
        source.value = source.options[0].value;
    }

    targetsEl.innerHTML = '';
    checks.forEach(function (check) {
        if (String(check.id) === String(source.value)) {
            return;
        }
        var label = document.createElement('label');
        label.className = 'siqo-split-target';
        var checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.value = check.id;
        checkbox.setAttribute('data-siqo-rest-target', check.id);
        label.appendChild(checkbox);
        var text = document.createElement('span');
        text.textContent = check.label + ' · ' + siqo_split_money(check.remaining);
        label.appendChild(text);
        targetsEl.appendChild(label);
    });

    source.onchange = function () {
        siqo_split_render_rest(block, block.__siqoState || state);
    };
}

function siqo_split_post(block, action, data, done) {
    var nonce   = block ? block.getAttribute('data-nonce') : '';
    var vars    = window.siqo_ajax_view_orders_vars || {};
    var ajaxUrl = vars.ajaxurl || '';
    ajaxUrl = typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url(ajaxUrl) : ajaxUrl;
    var tableId = jQuery('input[name="table_ID"]').val() || '';

    if (!nonce || !ajaxUrl || !tableId) {
        return;
    }

    jQuery.post(ajaxUrl, jQuery.extend({ action: action, nonce: nonce, table_id: tableId }, data))
        .done(function (response) {
            if (!response || !response.success || !response.data) {
                var message = response && response.data && response.data.message ? response.data.message : 'Operazione non riuscita.';
                window.alert(message);
                return;
            }
            if (response.data.state) {
                siqo_split_render(block, response.data.state);
            }
            if (typeof done === 'function') {
                done(response.data);
            }
        })
        .fail(function (xhr) {
            var message = xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message
                ? xhr.responseJSON.data.message
                : 'Errore di comunicazione.';
            window.alert(message);
        });
}

function siqo_split_move_item(block, itemId, checkId) {
    siqo_split_post(block, 'siqo_table_split_items', {
        item_ids: JSON.stringify([itemId]),
        check_id: checkId
    });
}

jQuery(document)
    .off('click.siqoCheckCreate', '[data-siqo-check-create]')
    .on('click.siqoCheckCreate', '[data-siqo-check-create]', function () {
        var block = this.closest('[data-siqo-table-split]');
        var label = (block.querySelector('[data-siqo-check-label]') || {}).value || '';
        var user  = (block.querySelector('[data-siqo-check-customer]') || {}).value || '0';
        var guest = (block.querySelector('[data-siqo-check-guest]') || {}).value || '';
        var customer = { user_id: parseInt(user, 10) || 0, name: guest };
        siqo_split_post(block, 'siqo_table_check_create', {
            label: label,
            customer: JSON.stringify(customer)
        }, function (data) {
            var status = block.querySelector('[data-siqo-check-create-status]');
            if (status) { status.textContent = data.message || 'Conto creato.'; }
            if (block.querySelector('[data-siqo-check-label]')) { block.querySelector('[data-siqo-check-label]').value = ''; }
            if (block.querySelector('[data-siqo-check-guest]')) { block.querySelector('[data-siqo-check-guest]').value = ''; }
        });
    })
    .off('click.siqoCheckBulk', '[data-siqo-check-bulk-create]')
    .on('click.siqoCheckBulk', '[data-siqo-check-bulk-create]', function () {
        var block = this.closest('[data-siqo-table-split]');
        var bulk  = (block.querySelector('[data-siqo-check-bulk]') || {}).value || '';
        siqo_split_post(block, 'siqo_table_check_create', { bulk_labels: bulk }, function (data) {
            var status = block.querySelector('[data-siqo-check-create-status]');
            if (status) { status.textContent = data.message || 'Conti creati.'; }
            if (block.querySelector('[data-siqo-check-bulk]')) { block.querySelector('[data-siqo-check-bulk]').value = ''; }
        });
    })
    .off('click.siqoCheckCustomer', '[data-siqo-check-customer-save]')
    .on('click.siqoCheckCustomer', '[data-siqo-check-customer-save]', function () {
        var block = this.closest('[data-siqo-table-split]');
        var checkId = parseInt((block.querySelector('[data-siqo-split-check]') || {}).value || 0, 10);
        if (!checkId) {
            window.alert('Seleziona un conto.');
            return;
        }
        var user  = (block.querySelector('[data-siqo-check-customer-select]') || {}).value || '0';
        var guest = (block.querySelector('[data-siqo-check-customer-name]') || {}).value || '';
        siqo_split_post(block, 'siqo_table_check_customer', {
            check_id: checkId,
            customer: JSON.stringify({ user_id: parseInt(user, 10) || 0, name: guest })
        }, function (data) {
            var status = block.querySelector('[data-siqo-check-customer-status]');
            if (status) { status.textContent = data.message || 'Cliente aggiornato.'; }
        });
    })
    .off('click.siqoRestApply', '[data-siqo-rest-apply]')
    .on('click.siqoRestApply', '[data-siqo-rest-apply]', function () {
        var block  = this.closest('[data-siqo-table-split]');
        var state  = block.__siqoState || {};
        var source = parseInt((block.querySelector('[data-siqo-rest-source]') || {}).value || 0, 10);
        var mode   = (block.querySelector('[data-siqo-rest-mode]') || {}).value || 'equal';
        var raw    = (block.querySelector('[data-siqo-rest-values]') || {}).value || '';
        var targets = [];
        block.querySelectorAll('[data-siqo-rest-target]:checked').forEach(function (node) {
            targets.push(parseInt(node.value, 10));
        });
        var sourceCheck = null;
        (state.checks || []).forEach(function (check) {
            if (Number(check.id) === source) { sourceCheck = check; }
        });
        if (!sourceCheck || !targets.length) {
            window.alert('Scegli il conto da dividere e almeno una destinazione.');
            return;
        }
        var total = Number(sourceCheck.total) || 0;
        var amounts = [];
        var values = raw.split(',').map(function (v) { return parseFloat(String(v).replace(',', '.')); }).filter(function (v) { return !isNaN(v); });
        if (mode === 'equal') {
            amounts = targets.map(function () { return Math.round((total / targets.length) * 100) / 100; });
        } else if (mode === 'percent') {
            if (values.length !== targets.length) { window.alert('Inserisci una percentuale per ogni conto.'); return; }
            var sum = values.reduce(function (a, b) { return a + b; }, 0);
            if (Math.abs(sum - 100) > 0.01) { window.alert('Le percentuali devono sommare 100.'); return; }
            amounts = values.map(function (v) { return Math.round((total * v / 100) * 100) / 100; });
        } else {
            if (values.length !== targets.length) { window.alert('Inserisci un importo per ogni conto.'); return; }
            amounts = values;
        }
        siqo_split_post(block, 'siqo_table_check_allocate', {
            from_check: source,
            targets: JSON.stringify(targets),
            amounts: JSON.stringify(amounts)
        }, function (data) {
            var status = block.querySelector('[data-siqo-rest-status]');
            if (status) { status.textContent = data.message || 'Importi divisi.'; }
        });
    });


function siqo_split_refresh(block) {
    if (!block) {
        return;
    }
    var tableInput = document.querySelector('input[name="table_ID"]');
    var tableId = tableInput ? tableInput.value : '';
    if (!tableId) {
        return;
    }

    var vars = window.siqo_ajax_view_orders_vars || {};
    var ajaxUrl = vars.ajaxurl || window.ajaxurl || '';
    ajaxUrl = typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url(ajaxUrl) : ajaxUrl;

    jQuery.ajax({
        type: 'POST',
        url: ajaxUrl,
        dataType: 'json',
        data: {
            action: 'siqo_table_payment_state',
            nonce: block.getAttribute('data-nonce') || '',
            table_id: tableId
        },
        success: function (response) {
            if (response && response.success && response.data) {
                siqo_split_render(block, response.data);
            }
        }
    });
}

function siqo_split_refresh_when_ready(block, attempts) {
    if (!block) {
        return;
    }
    var tableInput = document.querySelector('input[name="table_ID"]');
    if (tableInput && tableInput.value) {
        siqo_split_refresh(block);
        return;
    }
    if (attempts > 0) {
        window.setTimeout(function () {
            siqo_split_refresh_when_ready(block, attempts - 1);
        }, 150);
    }
}

document.addEventListener('click', function (event) {
    var card = event.target.closest('[fo_tableid]');
    if (card) {
        siqo_split_refresh_when_ready(document.querySelector('[data-siqo-table-split]'), 12);
        return;
    }

    var summary = event.target.closest('[data-siqo-table-split] > summary');
    if (summary) {
        siqo_split_refresh_when_ready(summary.parentElement, 12);
        return;
    }

    var button = event.target.closest('[data-siqo-split-submit]');
    if (!button) {
        return;
    }

    var block = button.closest('[data-siqo-table-split]');
    var amountEl = block ? block.querySelector('[data-siqo-split-amount]') : null;
    var methodEl = block ? block.querySelector('[data-siqo-split-method]') : null;
    var checkEl = block ? block.querySelector('[data-siqo-split-check]') : null;
    var statusEl = block ? block.querySelector('[data-siqo-split-status]') : null;
    var tableInput = document.querySelector('input[name="table_ID"]');
    var tableId = tableInput ? tableInput.value : '';

    if (!block || !amountEl || !methodEl || !tableId) {
        return;
    }

    var amount = amountEl.value.replace(',', '.').trim();
    if (!amount || isNaN(Number(amount)) || Number(amount) <= 0) {
        if (statusEl) { statusEl.textContent = 'Inserisci un importo valido.'; }
        return;
    }

    var vars = window.siqo_ajax_view_orders_vars || {};
    var ajaxUrl = vars.ajaxurl || window.ajaxurl || '';
    ajaxUrl = typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url(ajaxUrl) : ajaxUrl;

    button.disabled = true;
    if (statusEl) { statusEl.textContent = 'Registrazione…'; }

    jQuery.ajax({
        type: 'POST',
        url: ajaxUrl,
        dataType: 'json',
        data: {
            action: 'siqo_table_payment_add',
            nonce: block.getAttribute('data-nonce') || '',
            table_id: tableId,
            amount: amount,
            method: methodEl.value,
            check_id: checkEl ? checkEl.value : 0
        },
        success: function (response) {
            if (!response || !response.success || !response.data) {
                button.disabled = false;
                if (statusEl) {
                    statusEl.textContent = response && response.data && response.data.message ? response.data.message : 'Errore di comunicazione.';
                }
                return;
            }
            var state = response.data.state;
            if (state) {
                siqo_split_render(block, state);
                if (typeof siqo_pay_apply_billing_summary === 'function') {
                    siqo_pay_apply_billing_summary(state);
                }
            }
            if (typeof siqo_pay_refresh_state === 'function') {
                window.setTimeout(siqo_pay_refresh_state, 300);
            }
            amountEl.value = '';
            if (state && state.closed) {
                if (statusEl) { statusEl.textContent = 'Conto chiuso. Ricarico…'; }
                window.setTimeout(function () { window.location.reload(); }, 700);
            } else {
                button.disabled = false;
                if (statusEl) { statusEl.textContent = 'Pagamento registrato.'; }
            }
        },
        error: function (xhr) {
            button.disabled = false;
            if (statusEl) {
                var data = xhr && xhr.responseJSON && xhr.responseJSON.data ? xhr.responseJSON.data : null;
                statusEl.textContent = data && data.message ? data.message : 'Errore di comunicazione.';
            }
        }
    });
});

/* ---------- dividi per righe: crea conto ---------- */
document.addEventListener('click', function (event) {
    var assign = event.target.closest('[data-siqo-split-assign]');
    if (!assign) {
        return;
    }

    var block = assign.closest('[data-siqo-table-split]');
    var tableInput = document.querySelector('input[name="table_ID"]');
    var tableId = tableInput ? tableInput.value : '';
    var labelEl = block ? block.querySelector('[data-siqo-split-label]') : null;
    var statusEl = block ? block.querySelector('[data-siqo-split-assign-status]') : null;
    var checked = block ? block.querySelectorAll('[data-siqo-item-id]:checked') : [];
    var ids = [];

    Array.prototype.forEach.call(checked, function (checkbox) {
        ids.push(checkbox.getAttribute('data-siqo-item-id'));
    });

    if (!block || !tableId) {
        return;
    }
    if (!ids.length) {
        if (statusEl) { statusEl.textContent = 'Seleziona almeno una riga.'; }
        return;
    }

    var vars = window.siqo_ajax_view_orders_vars || {};
    var ajaxUrl = vars.ajaxurl || window.ajaxurl || '';
    ajaxUrl = typeof siqo_move_ajax_url === 'function' ? siqo_move_ajax_url(ajaxUrl) : ajaxUrl;

    assign.disabled = true;
    if (statusEl) { statusEl.textContent = 'Creazione conto…'; }

    jQuery.ajax({
        type: 'POST',
        url: ajaxUrl,
        dataType: 'json',
        data: {
            action: 'siqo_table_split_items',
            nonce: block.getAttribute('data-nonce') || '',
            table_id: tableId,
            item_ids: JSON.stringify(ids),
            label: labelEl ? labelEl.value : ''
        },
        success: function (response) {
            if (!response || !response.success || !response.data || !response.data.state) {
                assign.disabled = false;
                if (statusEl) {
                    statusEl.textContent = response && response.data && response.data.message ? response.data.message : 'Errore di comunicazione.';
                }
                return;
            }
            siqo_split_render(block, response.data.state);
            if (typeof siqo_pay_apply_billing_summary === 'function') {
                siqo_pay_apply_billing_summary(response.data.state);
            }
            if (typeof siqo_pay_refresh_state === 'function') {
                window.setTimeout(siqo_pay_refresh_state, 300);
            }
            assign.disabled = false;
            if (labelEl) { labelEl.value = ''; }
            if (statusEl) { statusEl.textContent = 'Conto creato.'; }
        },
        error: function (xhr) {
            assign.disabled = false;
            if (statusEl) {
                var data = xhr && xhr.responseJSON && xhr.responseJSON.data ? xhr.responseJSON.data : null;
                statusEl.textContent = data && data.message ? data.message : 'Errore di comunicazione.';
            }
        }
    });
});

