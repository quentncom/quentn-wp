(function( $ ) {
    // js-cookie v3.0.8 | MIT (https://github.com/js-cookie/js-cookie)
    !function(e,t){"object"==typeof exports&&"undefined"!=typeof module?module.exports=t():"function"==typeof define&&define.amd?define(t):(e="undefined"!=typeof globalThis?globalThis:e||self,function(){var n=e.Cookies,o=e.Cookies=t();o.noConflict=function(){return e.Cookies=n,o}}())}(this,(function(){"use strict";function e(e){for(var t=1;t<arguments.length;t++){var n=arguments[t];for(var o in n)"__proto__"!==o&&(e[o]=n[o])}return e}var t=function t(n,o){function r(t,r,i){if("undefined"!=typeof document){"number"==typeof(i=e({},o,i)).expires&&(i.expires=new Date(Date.now()+864e5*i.expires)),i.expires&&(i.expires=i.expires.toUTCString()),t=encodeURIComponent(t).replace(/%(2[346B]|5E|60|7C)/g,decodeURIComponent).replace(/[()]/g,escape);var c="";for(var u in i)i[u]&&(c+="; "+u,!0!==i[u]&&(c+="="+i[u].split(";")[0]));return document.cookie=t+"="+n.write(r,t)+c}}return Object.create({set:r,get:function(e){if("undefined"!=typeof document&&(!arguments.length||e)){for(var t=document.cookie?document.cookie.split("; "):[],o={},r=0;r<t.length;r++){var i=t[r].split("="),c=i.slice(1).join("=");try{var u=decodeURIComponent(i[0]);if(u in o||(o[u]=n.read(c,u)),e===u)break}catch(e){}}return e?o[e]:o}},remove:function(t,n){r(t,"",e({},n,{expires:-1}))},withAttributes:function(n){return t(this.converter,e({},this.attributes,n))},withConverter:function(n){return t(e({},this.converter,n),this.attributes)}},{attributes:{value:Object.freeze(o)},converter:{value:Object.freeze(n)}})}({read:function(e){return'"'===e[0]&&(e=e.slice(1,-1)),e.replace(/(%[\dA-F]{2})+/gi,decodeURIComponent)},write:function(e){return encodeURIComponent(e).replace(/%(2[346BF]|3[AC-F]|40|5[BDE]|60|7[BCD])/g,decodeURIComponent)}},{path:"/"});return t}));
    var CookiesQntn = Cookies.noConflict();
    $( document ).ready(function() {

        //look for contact fields in the query
        var params_raw = get_query();

        var params = clear_params(params_raw);

        //if params are not there, look in the cookie
        if ( $.isEmptyObject( params ) ) {
            params = getCookie();
        } else {
            //otherwise save params in cookie
            setCookie( params );
        }

        $.each( params, function( key, value ) {
            var qntnField = $("[data-qntn-field-name="+key+"]"); //selector
            if ( qntnField.length ) {
                if ( qntnField.is( ':radio' ) ) {
                    $( 'input[type=radio][name="'+ qntnField.attr('name') + '"][value="'+ value + '"]' ).prop( 'checked', true );
                } else if ( qntnField.is( ':input' ) || qntnField.is( ':select' ) ) {
                    qntnField.val( value );
                }
            }
        });
    });

    /**
     * Get quentn cookie
     *
     * @returns object
     */
    function getCookie() {
        var cookie;
        try {
            cookie = JSON.parse( CookiesQntn.get( 'qntnElementor' ) );
        } catch ( e ) {
            // no cookie or no valid JSON
        }
        return $.isPlainObject( cookie ) ? cookie : {};
    }

    /**
     * Set cookie
     *
     * @param object cookie
     */
    function setCookie(cookie) {
        CookiesQntn.set( 'qntnElementor', JSON.stringify( cookie ) );
    }

    /**
     * get URL query
     */
    function get_query() {
        var url = location.search;
        var qs = url.substring( url.indexOf( '?' ) + 1 ).split( '&' );
        for (var i = 0, result = {}; i < qs.length; i++) {
            qs[i] = qs[i].split( '=' );
            if ( qs[i][0] ) {
                result[qs[i][0]] = decodeURIComponent( qs[i][1].replace( /\+/g, ' ' ) );
            }
        }
        return result;
    }

    /**
     * remove fields which were not substituted params
     */
    function clear_params(params_raw) {
        var clean_params = {};
        $.each( params_raw, function( key, value ) {
            if (! ( value.indexOf('[') > -1 ) ) {
                clean_params[key] = value;
            }
        });
        return clean_params;
    }
} )( jQuery );