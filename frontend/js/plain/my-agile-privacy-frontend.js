/*!
* MyAgilePrivacy (https://www.myagileprivacy.com/)
* plain js version
*/

if( typeof map_full_config === 'undefined' ) { window.map_full_config = undefined; }
if( typeof map_ajax === 'undefined' )        { window.map_ajax = undefined; }

/* MAP_CONSENT_CODEC_START */
( function( root ) {
	'use strict';

	var DAY = 86400000;
	var HOUR = 3600000;
	var MAX_T = 4102444800000;
	var MAX_S = 4102444800;
	var D400 = { ms: 400 * DAY };
	var TRACE_KEEP = 15000;
	var M6 = { m: 6 };
	var CAP_C = 2048;
	var CAP_T = 512;
	var E_MAX = 1500;

	var SEC_ORDER = [ 'u', 'O', 'P', 'L', 'M', 'F', 'G', 'E', 'R', 'A', 'f', 'y', 'q', 'D' ];
	var SEC_X = [ 'u', 'O', 'P', 'L', 'M', 'F', 'G', 'E', 'R', 'A', 'f' ];
	var BLK_ORDER = [ 'a', 's', 'x', 'k', 'j', 'Y', 'g', 'm', 'l', 'e', 'd', 'h', 'i', 'o', 'w', 'b', 'r', 'c', 'f', 'v' ];
	var BLK_X = [ 'a', 'g', 'm', 'l', 'i', 'w', 'b', 'r' ];
	var T_ORDER = [ 'z', 't', 'e', 'n', 'p' ];

	var CM_KEYS = {
		g: [ 'ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage', 'functionality_storage', 'personalization_storage', 'security_storage' ],
		m: [ 'microsoft_ad_storage' ],
		l: [ 'clarity_ad_storage', 'clarity_analytics_storage' ]
	};
	var CM_NAMES = { g: 'map_consent_status', m: 'map_microsoft_consent_status', l: 'map_clarity_consent_status' };
	var CM_GOVERNED = CM_KEYS.g.slice( 0, 4 ).concat( CM_KEYS.m, CM_KEYS.l );
	function cmTok( L, i ) { return 'g' + CM_KEYS[L][i]; }
	function isCmTok( t ) { return [ 'g', 'm', 'l' ].some( function( L ) { return CM_KEYS[L].some( function( k ) { return t === 'g' + k; } ); } ); }

	var USA = [ [ 'O', 'map_ccpa_optout' ], [ 'P', 'map_ccpa_optout_wd' ], [ 'L', 'map_ccpa_limit' ], [ 'M', 'map_ccpa_limit_wd' ],
		[ 'F', 'map_ccpa_prof' ], [ 'G', 'map_ccpa_prof_wd' ], [ 'E', 'map_ccpa_optout_ex' ], [ 'R', 'map_us_refusal' ], [ 'A', 'map_us_reapply' ] ];
	var USA_PAT = {
		map_ccpa_optout: /^\d{9,11}\.\d{9,11}$/,
		map_ccpa_optout_wd: /^\d{9,11}$/,
		map_ccpa_optout_ex: /^[cg][a-z0-9_]{1,40}(\.[cg][a-z0-9_]{1,40}){0,49}$/,
		map_ccpa_limit: /^\d{9,11}$/,
		map_ccpa_limit_wd: /^\d{9,11}$/,
		map_ccpa_prof: /^\d{9,11}$/,
		map_ccpa_prof_wd: /^\d{9,11}$/,
		map_us_refusal: /^\d{9,11}(\.r)?$/,
		map_us_reapply: /^\d{9,11}$/,
		map_user_uuid: /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i
	};
	var USA_PAIRS = [ [ 'map_ccpa_optout', 'map_ccpa_optout_wd' ], [ 'map_ccpa_limit', 'map_ccpa_limit_wd' ], [ 'map_ccpa_prof', 'map_ccpa_prof_wd' ] ];

	var RE_TIME = /^(0|[1-9a-z][0-9a-z]{0,8})$/;
	var RE_INT_ID = /^(0|[1-9][0-9]{0,14})$/;
	var RE_RAW_ID = /^[A-Za-z0-9_]{1,64}$/;
	var RE_TOKEN = /^[cg][a-z0-9_]{1,40}$/;
	var B64 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
	var DOW = [ 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' ];
	var MON = [ 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' ];

	function cmpStr( a, b ) { return a < b ? -1 : ( a > b ? 1 : 0 ); }
	function has( o, k ) { return o !== null && typeof o === 'object' && Object.prototype.hasOwnProperty.call( o, k ); }
	function clone( x ) { return x === undefined ? undefined : JSON.parse( JSON.stringify( x ) ); }
	function isStr( x ) { return typeof x === 'string'; }
	function enc36( n ) { return n.toString( 36 ); }
	function dec36( s ) { return parseInt( s, 36 ); }
	function floorS( ms ) { return Math.floor( ms / 1000 ); }
	function pad2( n ) { return ( n < 10 ? '0' : '' ) + n; }

	function addMonths( ms, n ) {
		var d = new Date( ms );
		var y = d.getUTCFullYear();
		var m = d.getUTCMonth() + n;
		y += Math.floor( m / 12 );
		m = ( ( m % 12 ) + 12 ) % 12;
		var dim = new Date( Date.UTC( y, m + 1, 0 ) ).getUTCDate();
		var day = Math.min( d.getUTCDate(), dim );
		return Date.UTC( y, m, day, d.getUTCHours(), d.getUTCMinutes(), d.getUTCSeconds(), d.getUTCMilliseconds() );
	}

	function limitOf( now, dur ) { return dur.m ? addMonths( now + DAY, dur.m ) + DAY : now + DAY + dur.ms; }
	function clampOf( now, dur ) { return dur.m ? addMonths( now, dur.m ) : now + dur.ms; }

	function isoOf( t ) { return new Date( t ).toISOString(); }
	function parseIso( s ) {
		if( !isStr( s ) ) return null;
		var m = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2}):(\d{2})\.(\d{3})Z$/.exec( s );
		if( !m ) return null;
		var t = Date.UTC( +m[1], +m[2] - 1, +m[3], +m[4], +m[5], +m[6], +m[7] );
		if( !isFinite( t ) || t < 0 || t > MAX_T || isoOf( t ) !== s ) return null;
		return t;
	}

	function gmtOf( t ) {
		var d = new Date( t );
		return DOW[ d.getUTCDay() ] + ', ' + pad2( d.getUTCDate() ) + ' ' + MON[ d.getUTCMonth() ] + ' ' + d.getUTCFullYear() + ' ' +
			pad2( d.getUTCHours() ) + ':' + pad2( d.getUTCMinutes() ) + ':' + pad2( d.getUTCSeconds() ) + ' GMT';
	}
	function parseGmt( s ) {
		if( !isStr( s ) ) return null;
		var m = /^(Sun|Mon|Tue|Wed|Thu|Fri|Sat), (\d{2}) (Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec) (\d{4}) (\d{2}):(\d{2}):(\d{2}) GMT$/.exec( s );
		if( !m ) return null;
		var t = Date.UTC( +m[4], MON.indexOf( m[3] ), +m[2], +m[5], +m[6], +m[7] );
		if( !isFinite( t ) || t < 0 || t > MAX_T || gmtOf( t ) !== s ) return null;
		return t;
	}

	function bytesToB64u( b ) {
		var out = '';
		for( var i = 0; i < b.length; i += 3 )
		{
			var n = ( b[i] << 16 ) | ( ( i + 1 < b.length ? b[i + 1] : 0 ) << 8 ) | ( i + 2 < b.length ? b[i + 2] : 0 );
			var take = ( i + 2 < b.length ) ? 4 : ( ( i + 1 < b.length ) ? 3 : 2 );
			out += ( B64.charAt( ( n >> 18 ) & 63 ) + B64.charAt( ( n >> 12 ) & 63 ) + B64.charAt( ( n >> 6 ) & 63 ) + B64.charAt( n & 63 ) ).slice( 0, take );
		}
		return out;
	}
	function b64uToBytes( s ) {
		var bits = 0, acc = 0, out = [];
		for( var i = 0; i < s.length; i++ )
		{
			var v = B64.indexOf( s.charAt( i ) );
			if( v < 0 ) return null;
			acc = ( ( acc << 6 ) | v ) & 0xffffff;
			bits += 6;
			if( bits >= 8 ) { bits -= 8; out.push( ( acc >> bits ) & 255 ); }
		}
		return out;
	}
	function uuidBytesOk( b ) { return !!b && b.length === 16 && ( b[6] >> 4 ) === 4 && ( b[8] & 0xc0 ) === 0x80; }
	function parseU( s ) {
		if( !/^[A-Za-z0-9_-]{22}$/.test( s ) ) return null;
		var b = b64uToBytes( s );
		return ( uuidBytesOk( b ) && bytesToB64u( b ) === s ) ? s : null;
	}
	function uuidToU( hex ) {
		var h = hex.replace( /-/g, '' ).toLowerCase();
		var b = [];
		for( var i = 0; i < 32; i += 2 ) b.push( parseInt( h.substr( i, 2 ), 16 ) );
		return uuidBytesOk( b ) ? bytesToB64u( b ) : null;
	}
	function uToUuid( u ) {
		var b = b64uToBytes( u ), h = '';
		for( var i = 0; i < b.length; i++ ) h += ( b[i] < 16 ? '0' : '' ) + b[i].toString( 16 );
		return h.slice( 0, 8 ) + '-' + h.slice( 8, 12 ) + '-' + h.slice( 12, 16 ) + '-' + h.slice( 16, 20 ) + '-' + h.slice( 20 );
	}

	function pget( list, k ) { if( !list ) return undefined; for( var i = 0; i < list.length; i++ ) if( list[i][0] === k ) return list[i][1]; return undefined; }
	function pset( o, prop, k, v ) {
		if( !o[prop] ) o[prop] = [];
		for( var i = 0; i < o[prop].length; i++ ) if( o[prop][i][0] === k ) { o[prop][i][1] = v; return; }
		o[prop].push( [ k, v ] );
	}
	function pdel( o, prop, k ) {
		if( !o[prop] ) return;
		o[prop] = o[prop].filter( function( p ) { return p[0] !== k; } );
		if( !o[prop].length ) delete o[prop];
	}

	function canon( x ) {
		if( x === null || x === undefined ) return 'null';
		if( Array.isArray( x ) ) return '[' + x.map( canon ).join( ',' ) + ']';
		if( typeof x === 'object' )
		{
			var k = Object.keys( x ).filter( function( kk ) { return x[kk] !== undefined; } ).sort( cmpStr );
			if( !k.length ) return '[]';
			return '{' + k.map( function( kk ) { return JSON.stringify( kk ) + ':' + canon( x[kk] ); } ).join( ',' ) + '}';
		}
		if( typeof x === 'string' ) return JSON.stringify( x );
		if( typeof x === 'boolean' ) return x ? 'true' : 'false';
		return String( x );
	}

	function fail( why ) { return { fail: why }; }

	function SyntaxFail() {}

	function needTime( s, max ) {
		if( !RE_TIME.test( s ) ) throw new SyntaxFail();
		var t = dec36( s );
		if( t > ( max === undefined ? MAX_T : max ) ) throw new SyntaxFail();
		return t;
	}
	function needQ( s ) { if( !RE_TIME.test( s ) ) throw new SyntaxFail(); return dec36( s ); }

	function parseIdList( body, ints ) {
		var parts = body.split( '-' );
		if( ints )
		{
			var out = [], sum = 0;
			for( var i = 0; i < parts.length; i++ )
			{
				if( !( i === 0 ? /^(0|[1-9a-z][0-9a-z]{0,9})$/ : /^[1-9a-z][0-9a-z]{0,9}$/ ).test( parts[i] ) ) throw new SyntaxFail();
				sum += dec36( parts[i] );
				if( sum > 999999999999999 ) throw new SyntaxFail();
				out.push( sum );
			}
			return out;
		}
		parts.forEach( function( p ) { if( !RE_RAW_ID.test( p ) || RE_INT_ID.test( p ) || isCmTok( p ) ) throw new SyntaxFail(); } );
		return uniqSorted( parts );
	}

	function uniqSorted( list ) {
		var s = list.slice().sort( cmpStr );
		return s.filter( function( v, i ) { return i === 0 || v !== s[i - 1]; } );
	}

	function parseSecField( o, L, body ) {
		var m;
		switch( L )
		{
			case 'u': if( parseU( body ) === null ) throw new SyntaxFail(); o.u = body; return;
			case 'O':
				m = /^([0-9a-z]+)-([0-9a-z]+)$/.exec( body );
				if( !m ) throw new SyntaxFail();
				o.O = [ needTime( m[1], MAX_S ), needTime( m[2], MAX_S ) ];
				return;
			case 'P': case 'L': case 'M': case 'F': case 'G': case 'A': o[L] = needTime( body, MAX_S ); return;
			case 'y': o.y = needTime( body ); return;
			case 'E':
				var toks = body.split( '-' );
				if( toks.length > 50 || body.length > E_MAX ) throw new SyntaxFail();
				toks.forEach( function( t ) { if( !RE_TOKEN.test( t ) ) throw new SyntaxFail(); } );
				o.E = toks;
				return;
			case 'R':
				m = /^([0-9a-z]+)(-r)?$/.exec( body );
				if( !m ) throw new SyntaxFail();
				o.R = m[2] ? { t: needTime( m[1], MAX_S ), r: true } : { t: needTime( m[1], MAX_S ) };
				return;
			case 'f': if( body !== '1' ) throw new SyntaxFail(); o.f = '1'; return;
			case 'q': o.q = needQ( body ); return;
			case 'D': if( body !== 'h' && body !== 'd' ) throw new SyntaxFail(); o.D = body; return;
		}
	}

	function parseBlkField( o, L, body ) {
		var m;
		switch( L )
		{
			case 'a': if( !/^[yn-]{2}$/.test( body ) || body === '--' ) throw new SyntaxFail(); o.a = body; return;
			case 's': case 'x': o[L] = parseIdList( body, true ); return;
			case 'k': case 'j': o[L] = parseIdList( body, false ); return;
			case 'Y':
				var p = body.split( '-' );
				if( p.length % 2 ) throw new SyntaxFail();
				var y = [];
				for( var i = 0; i < p.length; i += 2 )
				{
					if( !RE_RAW_ID.test( p[i] ) || pget( y, p[i] ) !== undefined ) throw new SyntaxFail();
					y.push( [ p[i], needTime( p[i + 1] ) ] );
				}
				o.Y = y.sort( function( a, b ) { return cmpStr( a[0], b[0] ); } );
				return;
			case 'e':
				var ep = body.split( '-' ), el = [];
				if( ep.length % 2 || ep.length / 2 > CM_EXTRA_MAX ) throw new SyntaxFail();
				for( var ei = 0; ei < ep.length; ei += 2 )
				{
					if( !isCmExtra( ep[ei] ) || !/^[01]$/.test( ep[ei + 1] ) || ( el.length && cmpStr( el[ el.length - 1 ][0], ep[ei] ) >= 0 ) ) throw new SyntaxFail();
					el.push( [ ep[ei], ep[ei + 1] ] );
				}
				o.e = el;
				return;
			case 'g': case 'm': case 'l':
				var len = CM_KEYS[L].length;
				if( !new RegExp( '^[01-]{1,' + len + '}$' ).test( body ) || body.charAt( body.length - 1 ) === '-' ) throw new SyntaxFail();
				o[L] = body;
				return;
			case 'd': case 'h': case 'i': case 'w': case 'c': case 'f': case 'v': o[L] = needTime( body ); return;
			case 'b':
				m = /^([in])([0-9a-z]+)-(s?d?p?)$/.exec( body );
				if( !m ) throw new SyntaxFail();
				o.b = { form: m[1], t: needTime( m[2] ), letters: m[3] };
				return;
			case 'r': if( !/^(rp|r|p)$/.test( body ) ) throw new SyntaxFail(); o.r = body; return;
			case 'o': if( body !== '1' ) throw new SyntaxFail(); o.o = 1; return;
		}
	}

	function parseTField( o, L, body ) {
		var m;
		switch( L )
		{
			case 'z':
				m = /^([A-Za-z0-9]{0,16})-([bn])(-([a-z]{2})?)?$/.exec( body );
				if( !m ) throw new SyntaxFail();
				o.z = { country: m[1], native: m[2] === 'b' ? 'block' : 'noblock' };
				if( m[3] !== undefined ) o.z.region = m[4] === undefined ? '' : m[4];
				return;
			case 't': case 'e': case 'n': if( body !== '1' ) throw new SyntaxFail(); o[L] = '1'; return;
			case 'p':
				var parts = body.split( '_' ), seen = {};
				o.p = [];
				if( parts.length === 1 )
				{
					m = /^((?:[1-9a-z][0-9a-z]{0,11})?)-(0|[1-9a-z][0-9a-z]{0,8})(?:-([0-9a-z]+))?$/.exec( body );
					if( !m ) throw new SyntaxFail();
					o.p.push( { gen: m[1], q: dec36( m[2] ) } );
					if( m[3] !== undefined ) o.p[0].t = needTime( m[3] );
					return;
				}
				parts.forEach( function( s ) {
					var n = /^((?:[1-9a-z][0-9a-z]{0,11})?)-(0|[1-9a-z][0-9a-z]{0,8})-([0-9a-z]*)-([0-9a-z]+)$/.exec( s );
					if( !n || seen[ 'g' + n[1] ] ) throw new SyntaxFail();
					seen[ 'g' + n[1] ] = 1;
					var tr = { gen: n[1], q: dec36( n[2] ) };
					if( n[3] !== '' ) tr.t = needTime( n[3] );
					tr.x = needTime( n[4] );
					o.p.push( tr );
				} );
				return;
		}
	}

	function parseX( o, body, xable, order ) {
		if( body === '' ) return;
		var seen = {};
		body.split( '-' ).forEach( function( e ) {
			var m = /^([A-Za-z])(0|[1-9a-z][0-9a-z]{0,8})$/.exec( e );
			if( !m || seen[ m[1] ] ) throw new SyntaxFail();
			seen[ m[1] ] = 1;
			var t = needTime( m[2] ), known = order.indexOf( m[1] ) !== -1;
			if( known && xable.indexOf( m[1] ) === -1 ) return;
			pset( o, 'X', m[1], t );
		} );
	}

	function splitFields( str ) {
		if( !isStr( str ) ) return fail( 'syntax' );
		if( str.length > 4096 ) return fail( 'length' );
		if( !/^[A-Za-z0-9._-]*$/.test( str ) ) return fail( 'syntax' );
		var parts = str.split( '.' );
		if( parts[0] !== '1' ) return fail( /^[0-9]+$/.test( parts[0] ) ? 'version' : 'syntax' );
		var f = parts.slice( 1 );
		for( var i = 0; i < f.length; i++ ) if( !/^[A-Za-z][A-Za-z0-9_-]*$/.test( f[i] ) ) return fail( 'syntax' );
		return f;
	}

	function finishPart( o, xraw, xable, order ) {
		if( xraw !== null ) parseX( o, xraw, xable, order );
	}

	function parseC( str ) {
		var f = splitFields( str );
		if( !Array.isArray( f ) ) return f;
		var obj = { v: 1, sec: {}, blocks: [] };
		try
		{
			var cur = obj.sec, inBlock = false, xraw = null, seen = {}, keys = {};
			var close = function() {
				finishPart( cur, xraw, inBlock ? BLK_X : SEC_X, inBlock ? BLK_ORDER : SEC_ORDER );
			};
			for( var i = 0; i < f.length; i++ )
			{
				var L = f[i].charAt( 0 ), body = f[i].slice( 1 );
				if( L === 'B' )
				{
					close();
					var m = /^((?:[1-9a-z][0-9a-z]{0,11})?)$/.exec( body );
					if( !m || keys[ 'g' + body ] ) throw new SyntaxFail();
					keys[ 'g' + body ] = 1;
					cur = { gen: m[1], raw: f[i] };
					obj.blocks.push( cur );
					inBlock = true; xraw = null; seen = {};
					continue;
				}
				if( seen[L] ) throw new SyntaxFail();
				seen[L] = 1;
				if( inBlock ) cur.raw += '.' + f[i];
				if( L === 'X' ) { xraw = body; continue; }
				var order = inBlock ? BLK_ORDER : SEC_ORDER;
				if( order.indexOf( L ) === -1 ) { if( !cur.unk ) cur.unk = []; cur.unk.push( [ L, body ] ); continue; }
				if( inBlock ) parseBlkField( cur, L, body ); else parseSecField( cur, L, body );
			}
			close();
		}
		catch( e )
		{
			if( e instanceof SyntaxFail ) return fail( 'syntax' );
			throw e;
		}
		return obj;
	}

	function parseT( str ) {
		var f = splitFields( str );
		if( !Array.isArray( f ) ) return f;
		var obj = { v: 1 };
		try
		{
			var seen = {}, xraw = null;
			for( var i = 0; i < f.length; i++ )
			{
				var L = f[i].charAt( 0 ), body = f[i].slice( 1 );
				if( seen[L] ) throw new SyntaxFail();
				seen[L] = 1;
				if( L === 'X' ) { xraw = body; continue; }
				if( T_ORDER.indexOf( L ) === -1 ) { if( !obj.unk ) obj.unk = []; obj.unk.push( [ L, body ] ); continue; }
				parseTField( obj, L, body );
			}
			finishPart( obj, xraw, T_ORDER, T_ORDER );
			if( obj.p && obj.p.length === 1 && pget( obj.X, 'p' ) !== undefined ) obj.p[0].x = pget( obj.X, 'p' );
			pdel( obj, 'X', 'p' );
		}
		catch( e )
		{
			if( e instanceof SyntaxFail ) return fail( 'syntax' );
			throw e;
		}
		return obj;
	}

	function unkHas( o, L ) { return pget( o.unk, L ) !== undefined; }
	function present( o, L ) { return has( o, L ) || unkHas( o, L ); }
	function dropField( o, L ) { delete o[L]; pdel( o, 'unk', L ); pdel( o, 'X', L ); }

	function stripGrant( kind, L, v ) {
		if( kind === 'sec' ) return ( [ 'O', 'L', 'F', 'R', 'A' ].indexOf( L ) !== -1 ) ? v : null;
		if( kind === 't' ) return L === 'p' ? v : null;
		switch( L )
		{
			case 'a': var a = v.replace( /y/g, '-' ); return a === '--' ? null : a;
			case 'g': case 'm': case 'l': var g = v.replace( /1/g, '-' ).replace( /-+$/, '' ); return g === '' ? null : g;
			case 'x': case 'j': case 'i': case 'b': case 'r': return v;
		}
		return null;
	}

	function durOf( kind, L, known, req ) {
		if( !known ) return M6;
		if( kind === 'sec' ) return ( L === 'u' && !req ) ? M6 : D400;
		if( kind === 't' ) return ( L === 'n' ) ? { ms: 12 * HOUR } : ( L === 'p' ? M6 : { ms: 7 * DAY } );
		return M6;
	}

	function orderPairs( o, prop, order ) {
		if( !o[prop] ) return;
		var unkOrder = ( o.unk || [] ).map( function( p ) { return p[0]; } );
		var rank = function( k ) { var i = order.indexOf( k ); return i !== -1 ? i : order.length + unkOrder.indexOf( k ); };
		o[prop].sort( function( a, b ) { return rank( a[0] ) - rank( b[0] ); } );
	}

	function normOwnExpiry( o, kind, L, known, now, hState, req ) {
		var dur = durOf( kind, L, known, req );
		var exp = pget( o.X, L );
		var keepDenying = function( withX ) {
			if( !known ) { if( withX ) pset( o, 'X', L, clampOf( now, dur ) ); return; }
			var v = stripGrant( kind, L, o[L] );
			if( v === null ) { dropField( o, L ); return; }
			o[L] = v;
			if( withX ) pset( o, 'X', L, clampOf( now, dur ) );
		};
		if( exp !== undefined )
		{
			if( exp <= now ) dropField( o, L );
			else if( exp > limitOf( now, dur ) || exp > MAX_T ) pset( o, 'X', L, clampOf( now, dur ) );
			return;
		}
		if( kind !== 'blk' || hState === 'none' ) { if( known ) keepDenying( true ); return; }
		if( hState === 'expired' ) dropField( o, L );
	}

	function normSec( o, now ) {
		SEC_X.forEach( function( L ) { if( L !== 'u' && has( o, L ) ) normOwnExpiry( o, 'sec', L, true, now, 'none' ); } );
		if( has( o, 'u' ) ) normOwnExpiry( o, 'sec', 'u', true, now, 'none', [ 'O', 'P', 'L', 'M', 'F', 'G' ].some( function( L ) { return has( o, L ); } ) );
		( o.unk || [] ).slice().forEach( function( p ) { if( pget( o.X, p[0] ) !== undefined ) normOwnExpiry( o, 'sec', p[0], false, now, 'none' ); } );
		tidyX( o, SEC_ORDER );
	}

	function tidyX( o, order ) {
		if( o.X ) o.X = o.X.filter( function( p ) { return present( o, p[0] ); } );
		if( o.X && !o.X.length ) delete o.X;
		if( o.unk && !o.unk.length ) delete o.unk;
		orderPairs( o, 'X', order );
	}

	function normBlock( o, now, srv ) {
		var hState = 'none';
		if( has( o, 'h' ) )
		{
			if( o.h <= now ) hState = 'expired';
			else
			{
				hState = 'ok';
				if( o.h > limitOf( now, M6 ) || o.h > MAX_T ) o.h = clampOf( now, M6 );
			}
		}
		if( !srv && has( o, 'f' ) && ( addMonths( o.f, 6 ) <= now || addMonths( o.f, 6 ) > limitOf( now, M6 ) ) ) delete o.f;
		if( has( o, 'v' ) && ( addMonths( o.v, 6 ) + DAY <= now || o.v > now + DAY ) ) delete o.v;
		if( has( o, 'o' ) && !has( o, 'd' ) ) delete o.o;
		if( has( o, 'c' ) && o.c <= now ) delete o.c;
		else if( has( o, 'c' ) && o.c > now + DAY + D400.ms ) o.c = now + D400.ms;
		if( o.s && o.x ) o.s = o.s.filter( function( id ) { return o.x.indexOf( id ) === -1; } );
		if( o.k && o.j ) o.k = o.k.filter( function( id ) { return o.j.indexOf( id ) === -1; } );
		var hadG = has( o, 'g' );
		BLK_ORDER.forEach( function( L ) {
			if( [ 'h', 'Y', 'c', 'f', 'v', 'o', 's', 'x', 'k', 'j', 'd', 'e' ].indexOf( L ) !== -1 || !has( o, L ) ) return;
			if( L === 'g' || L === 'm' || L === 'l' ) normCm( o, L, now, hState );
			else normOwnExpiry( o, 'blk', L, true, now, hState );
		} );
		if( hState === 'expired' && has( o, 'a' ) && o.a.charAt( 0 ) === 'y' && pget( o.X, 'a' ) !== undefined ) { o.a = '-' + o.a.charAt( 1 ); if( o.a === '--' ) dropField( o, 'a' ); }
		if( has( o, 'e' ) && !has( o, 'g' ) && ( hState !== 'ok' || hadG ) ) delete o.e;
		if( has( o, 'd' ) && ( hState === 'expired' || hState === 'none' ) ) delete o.d;
		( o.unk || [] ).slice().forEach( function( p ) { normOwnExpiry( o, 'blk', p[0], false, now, hState ); } );
		[ [ 's', false ], [ 'k', false ], [ 'x', true ], [ 'j', true ] ].forEach( function( lp ) {
			var L = lp[0], deny = lp[1];
			if( !o[L] ) return;
			o[L] = o[L].filter( function( id ) {
				var key = String( id ), y = pget( o.Y, key );
				if( y !== undefined )
				{
					if( y <= now ) { pdel( o, 'Y', key ); return false; }
					if( y > limitOf( now, M6 ) || y > MAX_T ) pset( o, 'Y', key, clampOf( now, M6 ) );
					return true;
				}
				if( hState === 'ok' ) return true;
				if( hState === 'expired' ) return false;
				if( deny ) pset( o, 'Y', key, clampOf( now, M6 ) );
				return deny;
			} );
			if( !o[L].length ) delete o[L];
		} );
		if( o.Y )
		{
			var ids = [].concat( o.s || [], o.x || [], o.k || [], o.j || [] ).map( String );
			[ 'g', 'm', 'l' ].forEach( function( L ) { for( var i = 0; i < ( o[L] || '' ).length; i++ ) if( o[L].charAt( i ) !== '-' ) ids.push( cmTok( L, i ) ); } );
			o.Y = o.Y.filter( function( p ) { return ids.indexOf( p[0] ) !== -1; } ).sort( function( a, b ) { return cmpStr( a[0], b[0] ); } );
			if( !o.Y.length ) delete o.Y;
		}
		tidyX( o, BLK_ORDER );
		if( has( o, 'h' ) && ( hState === 'expired' || !hDependents( o ) ) ) delete o.h;
	}

	function hDependents( o ) {
		var dep = false;
		BLK_ORDER.forEach( function( L ) {
			if( [ 'h', 'Y', 'c', 'f', 'v', 'o', 's', 'x', 'k', 'j', 'e' ].indexOf( L ) !== -1 || !has( o, L ) ) return;
			if( pget( o.X, L ) === undefined && !( ( L === 'g' || L === 'm' || L === 'l' ) && cmAllTokens( o, L ) ) ) dep = true;
		} );
		if( has( o, 'e' ) && !has( o, 'g' ) ) dep = true;
		( o.unk || [] ).forEach( function( p ) { if( pget( o.X, p[0] ) === undefined ) dep = true; } );
		[ 's', 'x', 'k', 'j' ].forEach( function( L ) { ( o[L] || [] ).forEach( function( id ) { if( pget( o.Y, String( id ) ) === undefined ) dep = true; } ); } );
		return dep;
	}

	function cmAllTokens( o, L ) {
		for( var i = 0; i < o[L].length; i++ ) if( o[L].charAt( i ) !== '-' && pget( o.Y, cmTok( L, i ) ) === undefined ) return false;
		return true;
	}

	function normCm( o, L, now, hState ) {
		var lim = limitOf( now, M6 ), clamp = clampOf( now, M6 ), exp = pget( o.X, L ), state;
		if( exp !== undefined ) { state = exp <= now ? 'gone' : 'ok'; if( state === 'ok' && ( exp > lim || exp > MAX_T ) ) pset( o, 'X', L, clamp ); }
		else state = hState === 'ok' ? 'ok' : ( hState === 'expired' ? 'gone' : 'stripX' );
		var ch = o[L].split( '' ), loose = 0;
		for( var i = 0; i < ch.length; i++ )
		{
			if( ch[i] === '-' ) continue;
			var tok = cmTok( L, i ), y = pget( o.Y, tok );
			if( y !== undefined )
			{
				if( y <= now ) { pdel( o, 'Y', tok ); ch[i] = ( ch[i] === '1' && state === 'ok' && CM_GOVERNED.indexOf( CM_KEYS[L][i] ) !== -1 ) ? 'z' : '-'; }
				else if( y > lim || y > MAX_T ) pset( o, 'Y', tok, clamp );
				continue;
			}
			if( state === 'gone' || ( state !== 'ok' && ch[i] === '1' ) ) ch[i] = '-';
			else loose++;
		}
		var other = ch.some( function( x ) { return x === '0' || x === '1'; } );
		for( var j = 0; j < ch.length; j++ ) if( ch[j] === 'z' ) { if( other ) { ch[j] = '0'; loose++; } else ch[j] = '-'; }
		var v = ch.join( '' ).replace( /-+$/, '' );
		if( v === '' ) { dropField( o, L ); return; }
		o[L] = v;
		if( !loose ) pdel( o, 'X', L );
		else if( state === 'stripX' ) pset( o, 'X', L, clamp );
	}

	function blockEmpty( o ) {
		return !Object.keys( o ).some( function( k ) { return k !== 'gen' && k !== 'raw'; } );
	}

	function normC( obj, now, srv ) {
		if( !obj || obj.fail ) return obj;
		normSec( obj.sec, now );
		obj.blocks.forEach( function( b ) { normBlock( b, now, srv === true ); } );
		obj.blocks = obj.blocks.filter( function( b ) { return !blockEmpty( b ); } );
		return obj;
	}

	function normT( obj, now ) {
		if( !obj || obj.fail ) return obj;
		T_ORDER.forEach( function( L ) { if( L !== 'p' && has( obj, L ) ) normOwnExpiry( obj, 't', L, true, now, 'none' ); } );
		if( obj.p ) normTraces( obj, now );
		( obj.unk || [] ).slice().forEach( function( p ) { if( pget( obj.X, p[0] ) !== undefined ) normOwnExpiry( obj, 't', p[0], false, now, 'none' ); } );
		tidyX( obj, T_ORDER );
		return obj;
	}

	function normTraces( obj, now ) {
		var x = pget( obj.X, 'p' );
		if( x !== undefined && obj.p.length === 1 && obj.p[0].x === undefined ) obj.p[0].x = x;
		pdel( obj, 'X', 'p' );
		obj.p = obj.p.filter( function( tr ) {
			if( tr.x === undefined ) tr.x = clampOf( now, M6 );
			else if( tr.x <= now ) return false;
			else if( tr.x > limitOf( now, M6 ) || tr.x > MAX_T ) tr.x = clampOf( now, M6 );
			return true;
		} ).sort( function( a, b ) { return cmpStr( a.gen, b.gen ); } );
		if( !obj.p.length ) delete obj.p;
	}

	function oldCopy( o, ctx ) { return !!( ctx && ctx.cookieDomain === true && o && !o.fail && o.sec.D === 'h' ); }

	function decodeC( str, now, ctx ) {
		var o = parseC( str ), srv = !!( ctx && ctx.server === true );
		if( o && !o.fail ) o.blocks.forEach( function( b ) { if( !ctx || b.gen === genOf( ctx ) ) delete b.raw; } );
		o = normC( o, now, srv );
		if( oldCopy( o, ctx ) ) { o.blocks = o.blocks.map( function( b ) { return b.gen === genOf( ctx ) ? denialsOnly( b ) : b; } ); o = normC( o, now ); }
		return o;
	}

	function denialsOnly( b ) {
		var o = { gen: b.gen };
		var keepX = function( L ) { var x = pget( b.X, L ); if( x !== undefined ) pset( o, 'X', L, x ); };
		[ 'a', 'g', 'm', 'l' ].forEach( function( L ) {
			if( !has( b, L ) ) return;
			var v = stripGrant( 'blk', L, b[L] );
			if( v !== null ) { o[L] = v; keepX( L ); }
		} );
		[ 'x', 'j' ].forEach( function( L ) { if( b[L] ) o[L] = b[L].slice(); } );
		if( has( b, 'r' ) ) { o.r = b.r; keepX( 'r' ); }
		if( b.Y ) o.Y = clone( b.Y );
		if( has( b, 'h' ) ) o.h = b.h;
		return o;
	}

	function importDenials( o, B, now ) {
		var h6 = addMonths( now, 6 ), blk = findBlock( o, B.gen ), fresh = !blk, changed = false;
		if( fresh ) blk = { gen: B.gen };
		var hOf = function( v ) { return v !== undefined ? v : blk.h; };
		var a = ( blk.a || '--' ).split( '' ), ach = false;
		for( var i = 0; i < 2; i++ ) if( ( B.a || '' ).charAt( i ) === 'n' && a[i] !== 'n' ) { a[i] = 'n'; ach = true; }
		if( ach ) { blk.a = a.join( '' ); if( a[0] !== 'y' ) denyFor( blk, 'X', 'a', hOf( pget( blk.X, 'a' ) ), h6 ); delete blk.i; pdel( blk, 'X', 'i' ); changed = true; }
		var all = ach && ( B.a || '' ).charAt( 1 ) === 'n' ? [].concat( blk.s || [], blk.k || [] ) : [];
		[].concat( B.x || [], B.j || [], all ).forEach( function( id ) {
			var p = idList( String( id ), false );
			if( !p || ( blk[p.L] && blk[p.L].indexOf( p.v ) !== -1 ) ) return;
			removeId( blk, p.other, p.v );
			addId( blk, p.L, p.v );
			denyFor( blk, 'Y', String( p.v ), hOf( pget( blk.Y, String( p.v ) ) ), h6 );
			changed = true;
		} );
		[ 'g', 'm', 'l' ].forEach( function( L ) {
			for( var k = 0; k < ( B[L] || '' ).length; k++ )
			{
				if( B[L].charAt( k ) !== '0' || ( blk[L] || '' ).charAt( k ) === '0' ) continue;
				blk[L] = cmSet( blk[L], L, CM_KEYS[L][k], false );
				var tok = cmTok( L, k );
				denyFor( blk, 'Y', tok, pget( blk.Y, tok ) !== undefined ? pget( blk.Y, tok ) : hOf( pget( blk.X, L ) ), h6 );
				changed = true;
			}
		} );
		var letters = ( B.r || '' ) + ( blk.r || '' ), r = ( letters.indexOf( 'r' ) !== -1 ? 'r' : '' ) + ( letters.indexOf( 'p' ) !== -1 ? 'p' : '' );
		if( r && r !== blk.r ) { blk.r = r; denyFor( blk, 'X', 'r', hOf( pget( blk.X, 'r' ) ), h6 ); changed = true; }
		if( !changed ) return;
		delete blk.raw;
		if( blk.Y ) blk.Y.sort( function( x, y ) { return cmpStr( x[0], y[0] ); } );
		if( fresh ) { settleOne( blk, h6 ); o.blocks.push( blk ); }
	}

	function settleOne( blk, h6 ) {
		blk.h = h6;
		[ 'X', 'Y' ].forEach( function( P ) {
			if( !blk[P] ) return;
			blk[P] = blk[P].filter( function( p ) { return p[1] !== h6; } );
			if( !blk[P].length ) delete blk[P];
		} );
	}
	function decodeT( str, now ) { return normT( parseT( str ), now ); }

	function encIds( list, ints ) {
		if( ints )
		{
			var s = list.slice().sort( function( a, b ) { return a - b; } ), out = [], prev = 0;
			s.forEach( function( n, i ) { if( i && n === prev ) return; out.push( enc36( i ? n - prev : n ) ); prev = n; } );
			return out.join( '-' );
		}
		return uniqSorted( list ).join( '-' );
	}

	function encX( o, order ) {
		if( !o.X || !o.X.length ) return null;
		var c = { X: o.X.slice(), unk: o.unk };
		orderPairs( c, 'X', order );
		return 'X' + c.X.map( function( p ) { return p[0] + enc36( p[1] ); } ).join( '-' );
	}

	function encSecField( o, L ) {
		switch( L )
		{
			case 'u': return o.u;
			case 'O': return enc36( o.O[0] ) + '-' + enc36( o.O[1] );
			case 'E': return o.E.join( '-' );
			case 'R': return enc36( o.R.t ) + ( o.R.r ? '-r' : '' );
			case 'f': return '1';
			case 'D': return o.D;
		}
		return enc36( o[L] );
	}

	function encBlkField( o, L ) {
		switch( L )
		{
			case 'a': case 'g': case 'm': case 'l': case 'r': return o[L];
			case 's': case 'x': return encIds( o[L], true );
			case 'k': case 'j': return encIds( o[L], false );
			case 'Y': return o.Y.slice().sort( function( a, b ) { return cmpStr( a[0], b[0] ); } ).map( function( p ) { return p[0] + '-' + enc36( p[1] ); } ).join( '-' );
			case 'b': return o.b.form + enc36( o.b.t ) + '-' + o.b.letters;
			case 'e': return o.e.map( function( p ) { return p[0] + '-' + p[1]; } ).join( '-' );
		}
		return enc36( o[L] );
	}

	function encPart( o, order, encField ) {
		var out = [];
		order.forEach( function( L ) { if( has( o, L ) ) out.push( L + encField( o, L ) ); } );
		( o.unk || [] ).forEach( function( p ) { out.push( p[0] + p[1] ); } );
		var x = encX( o, order );
		if( x ) out.push( x );
		return out;
	}

	function encodeC( obj, scope ) {
		if( !obj || obj.fail ) throw new Error( 'cannot encode a failed or missing value' );
		var sec = obj.sec || {};
		if( scope === 'h' || scope === 'd' ) { sec = clone( sec ); sec.D = scope; }
		var out = [ '1' ].concat( encPart( sec, SEC_ORDER, encSecField ) );
		( obj.blocks || [] ).forEach( function( b ) {
			if( has( b, 'raw' ) ) { out.push( b.raw ); return; }
			out.push( 'B' + b.gen );
			out = out.concat( encPart( b, BLK_ORDER, encBlkField ) );
		} );
		return out.join( '.' );
	}

	function encTField( o, L ) {
		if( L === 'z' ) return o.z.country + '-' + ( o.z.native === 'block' ? 'b' : 'n' ) + ( has( o.z, 'region' ) ? '-' + o.z.region : '' );
		if( L === 'p' && o.p.length === 1 ) return o.p[0].gen + '-' + enc36( o.p[0].q ) + ( has( o.p[0], 't' ) ? '-' + enc36( o.p[0].t ) : '' );
		if( L === 'p' ) return o.p.map( function( tr ) { return tr.gen + '-' + enc36( tr.q ) + '-' + ( has( tr, 't' ) ? enc36( tr.t ) : '' ) + '-' + enc36( tr.x ); } ).join( '_' );
		return o[L];
	}

	function encodeT( obj ) {
		if( !obj || obj.fail ) throw new Error( 'cannot encode a failed or missing value' );
		var o = obj;
		if( obj.p && obj.p.length === 1 && obj.p[0].x !== undefined ) { o = clone( obj ); pset( o, 'X', 'p', obj.p[0].x ); }
		return [ '1' ].concat( encPart( o, T_ORDER, encTField ) ).join( '.' );
	}

	function normGen( g ) {
		var s = typeof g === 'string' ? g.replace( /^_+/, '' ) : ( ( typeof g === 'number' && Number.isInteger( g ) ) ? String( g ) : '' );
		return /^[1-9][0-9]{0,11}$/.test( s ) ? s : '';
	}
	function genOf( ctx ) { var g = normGen( ctx.gen ); return g === '' ? '' : enc36( parseInt( g, 10 ) ); }

	function scopeOf( ctx ) { return ( ctx && has( ctx, 'cookieDomain' ) ) ? ( ctx.cookieDomain === true ? 'd' : 'h' ) : undefined; }

	function fitCap( obj, ctx ) {
		var o = clone( obj ), g = genOf( ctx ), scope = scopeOf( ctx );
		var fits = function() { return encodeC( o, scope ).length <= CAP_C; };
		if( fits() ) return o;
		var own = function( b ) { return b.gen === g; };
		var steps = [];
		var others = o.blocks.map( function( b, i ) { return { i: i, b: b }; } ).filter( function( e ) { return !own( e.b ); } );
		var rank = function( b ) { return has( b, 'd' ) ? b.d : -1; };
		others.sort( function( a, b ) { return ( rank( a.b ) - rank( b.b ) ) || ( a.i - b.i ); } );
		others.forEach( function( e ) { steps.push( e.i ); } );
		for( var r = 0; r < steps.length && !fits(); r++ )
		{
			var rb = denialsOnly( o.blocks[ steps[r] ] );
			normBlock( rb, ctx.now );
			rb.raw = [ 'B' + rb.gen ].concat( encPart( rb, BLK_ORDER, encBlkField ) ).join( '.' );
			o.blocks[ steps[r] ] = rb;
		}
		o.blocks = o.blocks.filter( function( b ) { return !blockEmpty( b ); } );
		if( fits() ) return o;
		steps = o.blocks.map( function( b, i ) { return { i: i, b: b }; } ).filter( function( e ) { return !own( e.b ); } );
		steps.sort( function( a, b ) { return ( rank( a.b ) - rank( b.b ) ) || ( a.i - b.i ); } );
		steps = steps.map( function( e ) { return e.i; } );
		var orig = o.blocks, gone = {};
		var isGone = function( b, i ) { return !gone[i]; };
		for( var s = 0; s < steps.length && !fits(); s++ )
		{
			gone[ steps[s] ] = 1;
			o.blocks = orig.filter( isGone );
		}
		if( fits() ) return o;
		var now = ctx.now;
		var mine = null;
		o.blocks.forEach( function( b ) { if( own( b ) ) mine = b; } );
		if( mine && has( mine, 'e' ) ) { delete mine.e; if( fits() ) return o; }
		var refusal = { gen: g, a: 'nn', d: now, h: addMonths( now, 6 ) };
		if( mine ) { var pb = pendingBlock( mine, ctx ); [ 'g', 'm', 'l' ].forEach( function( L ) { if( has( pb, L ) ) refusal[L] = pb[L]; } ); }
		if( mine ) o.blocks[ o.blocks.indexOf( mine ) ] = refusal;
		if( fits() ) return o;
		( o.sec.unk || [] ).forEach( function( p ) { pdel( o.sec, 'X', p[0] ); } );
		delete o.sec.unk;
		tidyX( o.sec, SEC_ORDER );
		if( fits() ) return o;
		pdel( o.sec, 'X', 'E' );
		delete o.sec.E;
		tidyX( o.sec, SEC_ORDER );
		return o;
	}

	function fitCapT( obj, ctx ) {
		var o = clone( obj );
		if( encodeT( o ).length <= CAP_T ) return o;
		delete o.unk;
		tidyX( o, T_ORDER );
		if( !ctx || !o.p || encodeT( o ).length <= CAP_T ) return o;
		var g = genOf( ctx ), old = o.p.filter( function( tr ) { return tr.gen !== g; } );
		old.sort( function( a, b ) { return ( ( a.t || 0 ) - ( b.t || 0 ) ) || cmpStr( a.gen, b.gen ); } );
		for( var i = 0; i < old.length && encodeT( o ).length > CAP_T; i++ ) o.p = o.p.filter( function( tr ) { return tr !== old[i]; } );
		if( !o.p.length ) delete o.p;
		return o;
	}

	function vals( cookies, name ) {
		if( !has( cookies, name ) ) return [];
		var v = cookies[name];
		return ( Array.isArray( v ) ? v : [ v ] ).filter( isStr );
	}
	function numCmp( a, b ) {
		a = String( a ).replace( /^0+/, '' ); b = String( b ).replace( /^0+/, '' );
		if( a.length !== b.length ) return a.length < b.length ? -1 : 1;
		return cmpStr( a, b );
	}

	function usaPick( name, values ) {
		if( !values.length ) return null;
		if( name === 'map_ccpa_optout_ex' )
		{
			var common = values[0].split( '.' );
			values.forEach( function( v ) { var p = v.split( '.' ); common = common.filter( function( t ) { return p.indexOf( t ) !== -1; } ); } );
			common = common.filter( function( t, i ) { return common.indexOf( t ) === i; } );
			return common.length ? common.join( '.' ) : null;
		}
		if( name === 'map_user_uuid' ) return values[0].toLowerCase();
		var best = values[0];
		values.forEach( function( v ) {
			var a = v.split( '.' ), b = best.split( '.' ), c;
			if( name === 'map_ccpa_optout' )
			{
				c = numCmp( a[0], b[0] );
				if( c > 0 || ( c === 0 && numCmp( a[1], b[1] ) > 0 ) ) best = v;
			}
			else if( name === 'map_us_refusal' )
			{
				c = numCmp( a[0], b[0] );
				if( c > 0 || ( c === 0 && a.length > b.length ) ) best = v;
			}
			else if( numCmp( v, best ) > 0 ) best = v;
		} );
		return best;
	}

	function cmParse( values, keys ) {
		var state = {};
		values.forEach( function( v ) {
			var one = {};
			v.split( '|' ).forEach( function( pair ) { var p = pair.split( ':' ); one[ p[0] ] = ( p[1] === 'true' ); } );
			keys.forEach( function( k ) { if( has( one, k ) ) state[k] = has( state, k ) ? ( state[k] && one[k] ) : one[k]; } );
		} );
		var s = keys.map( function( k ) { return has( state, k ) ? ( state[k] ? '1' : '0' ) : '-'; } ).join( '' ).replace( /-+$/, '' );
		return s === '' ? null : s;
	}

	function cmString( L, v ) {
		var out = [];
		for( var i = 0; i < v.length; i++ ) if( v.charAt( i ) !== '-' ) out.push( CM_KEYS[L][i] + ':' + ( v.charAt( i ) === '1' ? 'true' : 'false' ) );
		return out.join( '|' );
	}

	var RE_CM_EXTRA = /^[a-z0-9_]{1,40}$/, CM_EXTRA_MAX = 16;
	function isCmExtra( k ) { return RE_CM_EXTRA.test( k ) && CM_KEYS.g.indexOf( k ) === -1; }
	function cmExtra( values ) {
		var state = Object.create( null );
		values.forEach( function( v ) {
			var one = Object.create( null );
			v.split( '|' ).forEach( function( pair ) { var p = pair.split( ':' ); if( isCmExtra( p[0] ) ) one[ p[0] ] = ( p[1] === 'true' ); } );
			Object.keys( one ).forEach( function( k ) { state[k] = ( k in state ) ? ( state[k] && one[k] ) : one[k]; } );
		} );
		return extraList( state );
	}
	function extraList( state ) {
		var keys = Object.keys( state ).sort( cmpStr ).slice( 0, CM_EXTRA_MAX );
		return keys.length ? keys.map( function( k ) { return [ k, state[k] ? '1' : '0' ]; } ) : null;
	}
	function extraMerge( a, b, over ) {
		var state = Object.create( null );
		( a || [] ).forEach( function( p ) { state[ p[0] ] = p[1] === '1'; } );
		( b || [] ).forEach( function( p ) { state[ p[0] ] = ( !over && ( p[0] in state ) ) ? ( state[ p[0] ] && p[1] === '1' ) : p[1] === '1'; } );
		return extraList( state );
	}
	function cmGString( g, e ) {
		var out = g ? [ cmString( 'g', g ) ] : [];
		( e || [] ).forEach( function( p ) { out.push( p[0] + ':' + ( p[1] === '1' ? 'true' : 'false' ) ); } );
		return out.filter( function( x ) { return x !== ''; } ).join( '|' );
	}

	function geoJson( z ) {
		return '{"country":"' + z.country + '","native":"' + z.native + '"' + ( has( z, 'region' ) ? ',"region":"' + z.region + '"' : '' ) + '}';
	}

	var TECH = [ [ 'z', 'map_geo' ], [ 't', 'map_tp' ], [ 'e', 'map_geo_tp' ], [ 'n', 'map_gtm_gw_reported' ] ];

	function geoOf( v ) {
		var m = isStr( v ) ? /^\{"country":"([A-Za-z0-9]{0,16})","native":"(block|noblock)"(?:,"region":"([a-z]{2})?")?\}$/.exec( v ) : null;
		if( !m ) return undefined;
		var z = { country: m[1], native: m[2] };
		if( v.indexOf( ',"region":' ) !== -1 ) z.region = m[3] === undefined ? '' : m[3];
		return z;
	}

	function optinOf( v ) {
		var m = isStr( v ) ? /^([^~]+)~(s?d?p?)$/.exec( v ) : null;
		if( !m ) return undefined;
		if( /^[0-9]{1,15}$/.test( m[1] ) ) return { form: 'n', t: parseInt( m[1], 10 ), letters: m[2] };
		var t = parseIso( m[1] );
		return t === null ? undefined : { form: 'i', t: t, letters: m[2] };
	}

	function usaSection( cookies, now ) {
		var sec = {}, picked = {};
		USA.forEach( function( p ) {
			var v = usaPick( p[1], vals( cookies, p[1] ).filter( function( x ) { return USA_PAT[ p[1] ].test( x ); } ) );
			if( v !== null ) picked[ p[1] ] = v;
		} );
		USA_PAIRS.forEach( function( p ) {
			if( !has( picked, p[0] ) || !has( picked, p[1] ) ) return;
			if( numCmp( picked[ p[1] ], picked[ p[0] ].split( '.' )[0] ) > 0 ) delete picked[ p[0] ]; else delete picked[ p[1] ];
		} );
		if( has( picked, 'map_ccpa_optout_ex' ) && !has( picked, 'map_ccpa_optout' ) && has( picked, 'map_ccpa_optout_wd' ) ) delete picked.map_ccpa_optout_ex;
		USA.forEach( function( p ) { if( has( picked, p[1] ) ) usaToField( sec, p[0], picked[ p[1] ], now ); } );
		return sec;
	}

	function usaToField( sec, L, v, now ) {
		var cap = function( x ) { return Math.min( parseInt( x, 10 ), MAX_S ); };
		if( L === 'O' ) { var o = v.split( '.' ); sec.O = [ cap( o[0] ), cap( o[1] ) ]; }
		else if( L === 'E' ) { sec.E = fitTokens( v.split( '.' ) ); if( !sec.E.length ) { delete sec.E; return; } }
		else if( L === 'R' ) sec.R = /\.r$/.test( v ) ? { t: cap( v ), r: true } : { t: cap( v ) };
		else sec[L] = cap( v );
		pset( sec, 'X', L, now + D400.ms );
	}

	function fitTokens( toks ) {
		var out = [];
		for( var i = 0; i < toks.length; i++ ) { if( out.concat( [ toks[i] ] ).join( '-' ).length > E_MAX ) break; out.push( toks[i] ); }
		return out;
	}

	function findBlock( c, gen36 ) {
		if( !c || c.fail || !c.blocks ) return null;
		for( var i = 0; i < c.blocks.length; i++ ) if( c.blocks[i].gen === gen36 ) return c.blocks[i];
		return null;
	}

	function pageMode( cfg, obj, ctx ) {
		if( cfg && typeof cfg === 'object' && ( has( cfg, 'consent_cookie_v' ) || has( cfg, 'consent_cookie_single' ) ) ) return cfg.consent_cookie_v === 1 && cfg.consent_cookie_single === true;
		var c = obj ? obj.c : null;
		return !!findBlock( c, genOf( ctx ) );
	}

	function cmExp( blk, L, field ) {
		var e = null;
		for( var i = 0; i < blk[L].length; i++ )
		{
			if( blk[L].charAt( i ) === '-' ) continue;
			var y = pget( blk.Y, cmTok( L, i ) ), v = ( y !== undefined ) ? y : field;
			if( v !== undefined && ( e === null || v < e ) ) e = v;
		}
		return e;
	}

	function pad9( n ) { var s = String( n ); while( s.length < 9 ) s = '0' + s; return s; }

	function legacyUsaValue( sec, L ) {
		switch( L )
		{
			case 'O': return pad9( sec.O[0] ) + '.' + pad9( sec.O[1] );
			case 'E': return sec.E.join( '.' );
			case 'R': return pad9( sec.R.t ) + ( sec.R.r ? '.r' : '' );
		}
		return pad9( sec[L] );
	}

	function failRefusal( out, sfx, now ) {
		var h = addMonths( now, 6 );
		out[ 'map_accepted_all_cookie_policy' + sfx ] = { v: '-1', exp: h };
		out[ 'map_accepted_something_cookie_policy' + sfx ] = { v: '-1', exp: h };
	}

	function todayNames( obj, ctx, pending ) {
		var out = {}, now = ctx.now, gen = normGen( ctx.gen ), sfx = gen ? '_' + gen : '';
		var put = function( name, v, exp ) { out[name] = { v: v, exp: exp === undefined ? null : exp }; };
		var c = obj ? obj.c : null, t = obj ? obj.t : null;
		var blk = ( c && !c.fail ) ? findBlock( c, genOf( ctx ) ) : null;
		var pend = !!( c && !c.fail ) && ( pending !== undefined ? pending === true : traceOpen( c, t, ctx ) );
		if( pend ) blk = findBlock( pendingC( blk ? c : { v: 1, sec: {}, blocks: [ { gen: genOf( ctx ) } ] }, ctx, now ), genOf( ctx ) ) || { gen: genOf( ctx ) };
		if( blk )
		{
			var sec = c.sec || {};
			var fexp = function( L ) { var x = pget( blk.X, L ); return x !== undefined ? x : blk.h; };
			var iexp = function( id ) { var y = pget( blk.Y, id ); return y !== undefined ? y : blk.h; };
			var acc = acceptedOf( blk );
			if( acc[0] ) put( 'map_accepted_all_cookie_policy' + sfx, acc[0].v, acc[0].exp );
			if( acc[1] ) put( 'map_accepted_something_cookie_policy' + sfx, acc[1].v, acc[1].exp );
			[ [ 's', '1' ], [ 'x', '-1' ], [ 'k', '1' ], [ 'j', '-1' ] ].forEach( function( p ) {
				( blk[ p[0] ] || [] ).forEach( function( id ) { put( 'map_cookie_' + id + sfx, p[1], iexp( String( id ) ) ); } );
			} );
			[ 'm', 'l' ].forEach( function( L ) { if( has( blk, L ) ) put( CM_NAMES[L] + sfx, cmString( L, blk[L] ), cmExp( blk, L, fexp( L ) ) ); } );
			if( has( blk, 'g' ) || has( blk, 'e' ) ) put( CM_NAMES.g + sfx, cmGString( blk.g, blk.e ), has( blk, 'g' ) ? cmExp( blk, 'g', fexp( 'g' ) ) : fexp( 'g' ) );
			if( has( blk, 'd' ) ) put( ctx.shield ? 'map_last_c_m_date' : 'map_last_c_m_date' + sfx, isoOf( blk.d ), blk.h );
			if( has( blk, 'i' ) ) put( 'map_implicit_consent' + sfx, isoOf( blk.i ), fexp( 'i' ) );
			if( has( blk, 'w' ) ) put( 'map_gpc_consent' + sfx, isoOf( blk.w ), fexp( 'w' ) );
			if( blk.b ) put( 'map_iab_optin' + sfx, ( blk.b.form === 'i' ? isoOf( blk.b.t ) : String( blk.b.t ) ) + '~' + blk.b.letters, fexp( 'b' ) );
			if( has( blk, 'r' ) ) put( 'map_refusal_mark' + sfx, blk.r, fexp( 'r' ) );
			if( has( blk, 'c' ) ) put( 'MAP_GMTString' + sfx, gmtOf( blk.c ), blk.c );
			USA.forEach( function( p ) { if( has( sec, p[0] ) ) put( p[1], legacyUsaValue( sec, p[0] ), pget( sec.X, p[0] ) ); } );
			if( has( sec, 'u' ) ) put( 'map_user_uuid', uToUuid( sec.u ), pget( sec.X, 'u' ) );
			if( has( sec, 'f' ) ) put( 'map_iab_sf1_rev', '1', pget( sec.X, 'f' ) );
			if( has( sec, 'y' ) && sec.y <= now && now - sec.y < 3 * DAY ) put( 'map_ccpa_renew', '1', sec.y + 3 * DAY );
			if( marksStale( c, blk, {}, ctx ) ) delete out[ 'map_implicit_consent' + sfx ];
			if( marksStale( c, blk, {}, ctx, true ) ) delete out[ 'map_gpc_consent' + sfx ];
		}
		if( t && !t.fail )
		{
			if( t.z ) put( 'map_geo', geoJson( t.z ), pget( t.X, 'z' ) );
			[ [ 't', 'map_tp' ], [ 'e', 'map_geo_tp' ], [ 'n', 'map_gtm_gw_reported' ] ].forEach( function( p ) { if( has( t, p[0] ) ) put( p[1], '1', pget( t.X, p[0] ) ); } );
		}
		return out;
	}

	function marksStale( c, blk, cookies, ctx, signal ) {
		if( !( ctx.shield || normGen( ctx.gen ) === '' ) ) return false;
		if( !has( blk, 'd' ) ) return vals( cookies || {}, 'map_last_c_m_date' ).some( function( v ) { return parseIso( v ) !== null; } );
		var lim = addMonths( blk.d, 6 );
		var point = function( b ) { return [].concat( ( b.X || [] ).filter( function( p ) { return p[0] === 'a'; } ), b.Y || [] ).some( function( p ) { return p[1] >= lim; } ); };
		var newer = c.blocks.some( function( b ) { return b.gen !== blk.gen && ( ( has( b, 'd' ) && b.d > blk.d ) || ( signal === true && point( b ) ) ); } );
		return newer || vals( cookies || {}, 'map_last_c_m_date' ).some( function( v ) { var t = parseIso( v ); return t !== null && t > blk.d; } );
	}

	function marksValid( obj, cookies, ctx ) {
		var c = obj ? obj.c : null, blk = ( c && !c.fail ) ? findBlock( c, genOf( ctx ) ) : null;
		if( !blk ) return { implicit: false, signal: false };
		var stale = marksStale( c, blk, cookies, ctx );
		return {
			implicit: has( blk, 'i' ) && !stale && ( has( blk, 'd' ) ? blk.i === blk.d : ( blk.a || '' ).charAt( 0 ) === 'y' ),
			signal: has( blk, 'w' ) && has( blk, 'd' ) && blk.w === blk.d && !marksStale( c, blk, cookies, ctx, true )
		};
	}

	function hasNeighbour( cookies, gen ) {
		var sfx = gen ? '_' + gen : '', old = gen ? '__' + gen : '';
		return Object.keys( cookies ).some( function( n ) {
			var m = /^map_accepted_(?:all|something)_cookie_policy(.*)$/.exec( n );
			return !!m && m[1] !== sfx && ( !old || m[1] !== old );
		} );
	}

	function legacyDeletes( cookies, ctx, c ) {
		var gen = normGen( ctx.gen ), sfx = gen ? '_' + gen : '';
		var own = [ 'map_implicit_consent', 'map_gpc_consent', 'map_iab_optin', 'map_refusal_mark', 'MAP_GMTString', CM_NAMES.g, CM_NAMES.m, CM_NAMES.l ].map( function( n ) { return n + sfx; } );
		var shared = [ 'map_user_uuid', 'map_iab_sf1_rev', 'map_geo', 'map_tp', 'map_geo_tp', 'map_gtm_gw_reported', 'map_last_c_m_date' ];
		if( sfx ) own.push( 'map_last_c_m_date' + sfx, 'map_form_date' + sfx );
		var nb = hasNeighbour( cookies, gen );
		var sec = ( c && !c.fail && c.sec ) ? c.sec : {};
		var keepU = ctx.ccpaTab === true || USA.some( function( p ) { return p[0] !== 'R' && p[0] !== 'A' && ( has( sec, p[0] ) || vals( cookies, p[1] ).length > 0 ); } );
		return Object.keys( cookies ).filter( function( n ) {
			if( n === 'map_user_uuid' && keepU ) return false;
			return own.indexOf( n ) !== -1 || legacyId( n, gen ) !== null || ( !nb && shared.indexOf( n ) !== -1 );
		} ).sort( cmpStr );
	}

	function importBare( c0, cookies, ctx, base, t ) {
		var g36 = genOf( ctx ), tmp = c0 ? clone( c0 ) : { v: 1, sec: {}, blocks: [] };
		tmp.blocks.push( { gen: g36 } );
		var r = importForeign( { c: tmp, t: t || null }, cookies, ctx, base !== undefined ? base : c0 );
		if( r.imported.length ) return { c: settleBlock( r.c, g36, ctx.now ), imported: r.imported, renewedOnly: r.renewedOnly, datedBy: r.datedBy, formMark: r.formMark };
		return r.served ? { c: r.c, imported: [] } : { c: c0, imported: [] };
	}

	function mirrorKept( c0, cookies, ctx ) {
		var gen = normGen( ctx.gen ), sfx = gen ? '_' + gen : '', acc = ACC_NAMES.map( function( n ) { return n + sfx; } );
		var mine = [ 'map_refusal_mark' + sfx, CM_NAMES.g + sfx, CM_NAMES.m + sfx, CM_NAMES.l + sfx ];
		if( Object.keys( cookies ).some( function( n ) { return mine.indexOf( n ) !== -1 || legacyId( n, gen ) !== null || ( acc.indexOf( n ) !== -1 && vals( cookies, n ).some( function( v ) { return v !== '-1'; } ) ); } ) ) return [];
		var blk = ( c0 && !c0.fail ) ? findBlock( c0, genOf( ctx ) ) : null, a = ( blk && blk.a ) || '--';
		return acc.filter( function( n, i ) { return a.charAt( i ) === '-' && vals( cookies, n ).length > 0; } );
	}

	function mirrorOnly( c0, cookies, ctx ) {
		var kept = mirrorKept( c0, cookies, ctx ), out = {};
		if( !kept.length ) return cookies;
		Object.keys( cookies ).forEach( function( n ) { if( kept.indexOf( n ) === -1 ) out[n] = cookies[n]; } );
		return out;
	}

	function writePlan( obj, cookies, ctx, prev ) {
		var c0 = obj ? obj.c : null, g36 = genOf( ctx ), r, del;
		var bare = !( c0 && c0.fail ) && !findBlock( c0, g36 );
		var kept = mirrorKept( prev !== undefined ? prev : c0, cookies, ctx ), ck = mirrorOnly( prev !== undefined ? prev : c0, cookies, ctx );
		r = bare ? importBare( c0, ck, ctx, prev, obj ? obj.t : null ) : importForeign( obj, ck, ctx, prev );
		var held = r.imported.filter( function( n ) { return ( r.renewedOnly || [] ).indexOf( n ) === -1 && !USA.some( function( p ) { return p[1] === n; } ); } );
		if( held.length ) Object.keys( cookies ).forEach( function( n ) { if( legacyId( n, normGen( ctx.gen ) ) !== null && vals( cookies, n ).indexOf( '-1' ) !== -1 && held.indexOf( n ) === -1 ) held.push( n ); } );
		if( held.length && r.datedBy ) held.push( r.datedBy );
		if( held.length && r.formMark ) held.push( r.formMark );
		r = keepUuid( alignUsa( closePairs( r, cookies, ctx, prev ), cookies, ctx, prev ), cookies, ctx );
		if( r.c && !r.c.fail ) r.c = fitCap( r.c, ctx );
		var keep = mirror( { c: r.c, t: null }, ctx ).set, m = mirror( { c: r.c, t: null }, ctx, cookies, prev !== undefined ? prev : c0 );
		if( bare )
		{
			del = r.imported.filter( function( n ) { return !has( keep, n ); } );
			m.del.forEach( function( n ) { if( n.indexOf( 'map_accepted_' ) !== 0 && del.indexOf( n ) === -1 ) del.push( n ); } );
			Object.keys( cookies ).forEach( function( n ) { if( legacyId( n, normGen( ctx.gen ) ) !== null && vals( cookies, n ).indexOf( '1' ) !== -1 && del.indexOf( n ) === -1 ) del.push( n ); } );
		}
		else
		{
			del = legacyDeletes( cookies, ctx, r.c ).filter( function( n ) { return !has( keep, n ); } );
			m.del.forEach( function( n ) { if( del.indexOf( n ) === -1 ) del.push( n ); } );
			var rb = ( r.c && !r.c.fail ) ? findBlock( r.c, g36 ) : null, ra = ( rb && rb.a ) || '--', sfx = normGen( ctx.gen ) ? '_' + normGen( ctx.gen ) : '';
			del = del.filter( function( n ) { return !( kept.indexOf( n ) !== -1 && ra.charAt( ACC_NAMES.map( function( x ) { return x + sfx; } ).indexOf( n ) ) === '-' ); } );
		}
		del = del.filter( function( n ) { return held.indexOf( n ) === -1; } );
		if( r.uuid ) m.set.map_user_uuid = r.uuid;
		return { c: r.c, imported: r.imported, set: m.set, del: del.sort( cmpStr ) };
	}

	function closePairs( r, cookies, ctx, prev ) {
		var c = r.c;
		if( !c || c.fail ) return r;
		var o = clone( c ), changed = false, ps = ( prev && !prev.fail && prev.sec ) ? prev.sec : {};
		[ [ 'O', 'map_ccpa_optout', 'P', 'map_ccpa_optout_wd' ], [ 'L', 'map_ccpa_limit', 'M', 'map_ccpa_limit_wd' ], [ 'F', 'map_ccpa_prof', 'G', 'map_ccpa_prof_wd' ] ].forEach( function( q ) {
			if( !has( o.sec, q[0] ) || !has( o.sec, q[2] ) ) return;
			var wins = o.sec[ q[2] ] > ( q[0] === 'O' ? o.sec.O[0] : o.sec[ q[0] ] );
			var lose = wins ? q[0] : q[2], name = wins ? q[1] : q[3];
			if( vals( cookies, name ).length || ( prev !== undefined && !has( ps, lose ) ) ) return;
			delete o.sec[ lose ];
			pdel( o.sec, 'X', lose );
			if( lose === 'O' ) { delete o.sec.E; pdel( o.sec, 'X', 'E' ); }
			changed = true;
		} );
		if( !changed ) return r;
		if( !r.imported.length && !r.bumped ) bump( o );
		return { c: normC( o, ctx.now ), imported: r.imported, bumped: true };
	}

	function alignUsa( r, cookies, ctx, prev ) {
		var c = r.c;
		if( !( ctx.cookieDomain === true || ctx.cookieDomainOffHost === true ) || !c || c.fail ) return r;
		var o = clone( c ), changed = false, ps = ( prev && !prev.fail && prev.sec ) ? prev.sec : null;
		USA.forEach( function( p ) {
			if( p[0] === 'E' || !has( o.sec, p[0] ) ) return;
			if( prev !== undefined && !( ps && has( ps, p[0] ) && legacyUsaValue( ps, p[0] ) === legacyUsaValue( o.sec, p[0] ) ) ) return;
			var phys = vals( cookies, p[1] ).filter( function( x ) { return USA_PAT[ p[1] ].test( x ); } );
			if( !phys.length || phys.some( function( x ) { var t = {}; usaToField( t, p[0], x, ctx.now ); return legacyUsaValue( t, p[0] ) === legacyUsaValue( o.sec, p[0] ); } ) ) return;
			var t = {};
			usaToField( t, p[0], usaPick( p[1], phys ), ctx.now );
			var mine = legacyUsaValue( o.sec, p[0] ), theirs = legacyUsaValue( t, p[0] );
			if( mine === theirs || ( p[0] === 'R' && !!o.sec.R.r !== !!t.R.r ) ) return;
			o.sec[ p[0] ] = t[ p[0] ];
			changed = true;
		} );
		if( !changed ) return r;
		if( !r.imported.length ) bump( o );
		return { c: normC( o, ctx.now ), imported: r.imported, bumped: true };
	}

	function keepUuid( r, cookies, ctx ) {
		var c = r.c;
		if( !c || c.fail ) return r;
		var req = [ 'O', 'P', 'L', 'M', 'F', 'G' ].some( function( L ) { return has( c.sec, L ); } );
		var phys = vals( cookies, 'map_user_uuid' ).filter( function( x ) { return USA_PAT.map_user_uuid.test( x ); } );
		var pu = phys.length ? uuidToU( usaPick( 'map_user_uuid', phys ) ) : null;
		var out = { c: c, imported: r.imported };
		if( !has( c.sec, 'u' ) )
		{
			if( pu === null ) return out;
			var o = clone( c ), own = findBlock( o, genOf( ctx ) );
			o.sec.u = pu;
			pset( o.sec, 'X', 'u', req ? ctx.now + D400.ms : ( own && has( own, 'h' ) ? own.h : addMonths( ctx.now, 6 ) ) );
			if( !r.imported.length && !r.bumped ) bump( o );
			out.c = normC( o, ctx.now );
			return out;
		}
		if( !( ctx.cookieDomain === true || ctx.cookieDomainOffHost === true ) || !req ) return out;
		if( phys.some( function( x ) { return uuidToU( x.toLowerCase() ) === c.sec.u; } ) ) return out;
		out.uuid = { v: uToUuid( c.sec.u ), exp: pget( c.sec.X, 'u' ) === undefined ? null : pget( c.sec.X, 'u' ) };
		return out;
	}

	function zoneImplicit( obj, ctx ) {
		var c = obj ? obj.c : null;
		if( c && c.fail ) return false;
		var blk = findBlock( c, genOf( ctx ) );
		return !( blk && ( blk.a || '' ).charAt( 0 ) === 'n' && pget( blk.X, 'a' ) !== undefined );
	}

	function acceptedOf( blk ) {
		var out = [ null, null ];
		if( !blk ) return out;
		var a = blk.a || '--', x = pget( blk.X, 'a' ), exp = x !== undefined ? x : ( has( blk, 'h' ) ? blk.h : null );
		for( var i = 0; i < 2; i++ ) if( a.charAt( i ) !== '-' ) out[i] = { v: a.charAt( i ) === 'y' ? '1' : '-1', exp: exp };
		return out;
	}

	function settleBlock( c, gen36, now ) {
		var o = clone( c ), blk = findBlock( o, gen36 );
		if( blk ) settleOne( blk, addMonths( now, 6 ) );
		return normC( o, now );
	}

	function legacyId( name, gen ) {
		if( name.indexOf( 'map_cookie_' ) !== 0 ) return null;
		var rest = name.slice( 11 ), sfx = gen ? '_' + gen : '', old = gen ? '__' + gen : '', id;
		if( gen )
		{
			if( rest.length > old.length && rest.slice( -old.length ) === old ) return null;
			if( !( rest.length > sfx.length && rest.slice( -sfx.length ) === sfx ) ) return null;
			id = rest.slice( 0, -sfx.length );
		}
		else
		{
			if( /_\d{9,11}$/.test( rest ) ) return null;
			id = rest;
		}
		return idList( id, false ) ? id : null;
	}

	function denyFor( o, prop, key, cur, h6 ) { if( cur === undefined || cur < h6 ) pset( o, prop, key, h6 ); }

	function importForeign( obj, cookies, ctx, base ) {
		var now = ctx.now, gen = normGen( ctx.gen ), sfx = gen ? '_' + gen : '';
		var c = obj ? obj.c : null;
		var blk0 = ( c && !c.fail ) ? findBlock( c, genOf( ctx ) ) : null;
		if( !blk0 ) return { c: c, imported: [] };
		var o = clone( c ), blk = findBlock( o, genOf( ctx ) ), sec = o.sec, got = [], ren = [];
		var b0 = base !== undefined ? base : c, bsec = ( b0 && !b0.fail && b0.sec ) ? b0.sec : {};
		var mir = mirror( { c: b0, t: null }, ctx ).set, h6 = addMonths( now, 6 );
		var foreign = function( n ) { return vals( cookies, n ).filter( function( x ) { return !( has( mir, n ) && mir[n].v === x ); } ); };
		var hOf = function( v ) { return v !== undefined ? v : blk.h; };
		var hImp = h6, dn = ( ctx.shield || gen === '' ) ? 'map_last_c_m_date' : 'map_last_c_m_date' + sfx, ld = null;
		var ldOwn = false;
		( dn !== 'map_last_c_m_date' + sfx && sfx ? [ dn, 'map_last_c_m_date' + sfx ] : [ dn ] ).forEach( function( nm ) { foreign( nm ).forEach( function( v ) { var x = parseIso( v ); if( x !== null && ( ld === null || x > ld ) ) { ld = x; ldOwn = nm !== dn; } } ); } );
		var fmark = null;
		if( !ldOwn && ld !== null && sfx && dn === 'map_last_c_m_date' + sfx && foreign( 'map_form_date' + sfx ).some( function( v ) { return parseIso( v ) === ld; } ) ) { ldOwn = true; fmark = 'map_form_date' + sfx; }
		var undated = ctx.gpc === true && !( ctx.prevImport === true && ctx.prevFull !== true );
		if( !undated && ld !== null && ( ldOwn || foreign( 'map_refusal_mark' + sfx ).some( function( v ) { return /^rp?$/.test( v ); } ) ) )
		{
			var po = vals( cookies, 'map_ccpa_optout' )[0], om = isStr( po ) ? /^(\d{9,11})\.(\d{9,11})$/.exec( po ) : null;
			var o2 = om ? parseInt( om[2], 10 ) : ( has( bsec, 'O' ) ? bsec.O[1] : null ), o1 = om ? parseInt( om[1], 10 ) : ( has( bsec, 'O' ) ? bsec.O[0] : null );
			if( ldOwn || !( o2 !== null && Math.abs( o2 - floorS( ld ) ) <= 1 && o1 < o2 ) ) undated = true;
		}
		var ot = ( obj && obj.t && !obj.t.fail ) ? ownTrace( obj.t, genOf( ctx ) ) : null;
		if( ot && ot.x !== undefined && ( ld === null || ot.x >= addMonths( ld, 6 ) ) && traceOpen( c, obj.t, ctx ) ) { if( ot.x + 1 > now && ot.x + 1 < h6 ) hImp = ot.x + 1; }
		else
		{
			if( ot && ( ot.t === undefined || ( ld !== null && ot.t >= ld ) ) ) undated = true;
			if( ld !== null && !undated && ld <= now && ( !has( blk0, 'd' ) || ld > blk0.d ) && addMonths( ld, 6 ) > now && addMonths( ld, 6 ) < h6 ) hImp = addMonths( ld, 6 );
		}
		if( ctx.prevImport === true && !undated && ld !== null && ld <= now && addMonths( ld, 6 ) > now && addMonths( ld, 6 ) < h6 ) hImp = addMonths( ld, 6 );
		var a = ( blk.a || '--' ).split( '' );
		[ 'map_accepted_all_cookie_policy' + sfx, 'map_accepted_something_cookie_policy' + sfx ].forEach( function( n, i ) {
			if( foreign( n ).indexOf( '-1' ) !== -1 && a[i] !== 'n' ) { a[i] = 'n'; got.push( n ); }
		} );
		if( got.length )
		{
			blk.a = a.join( '' );
			if( a[0] !== 'y' ) denyFor( blk, 'X', 'a', hOf( pget( blk.X, 'a' ) ), hImp );
			delete blk.i;
			pdel( blk, 'X', 'i' );
		}
		var deny = function( id, hh ) {
			var p = idList( String( id ), false );
			removeId( blk, p.other, p.v );
			if( !( blk[p.L] && blk[p.L].indexOf( p.v ) !== -1 ) ) addId( blk, p.L, p.v );
			denyFor( blk, 'Y', String( p.v ), hOf( pget( blk.Y, String( p.v ) ) ), hh || h6 );
		};
		if( got.indexOf( 'map_accepted_something_cookie_policy' + sfx ) !== -1 ) [].concat( blk.s || [], blk.k || [] ).forEach( function( id ) { deny( id, hImp ); } );
		var renew = [ 'map_accepted_all_cookie_policy' + sfx, 'map_accepted_something_cookie_policy' + sfx ].some( function( n ) { return vals( cookies, n ).indexOf( '-1' ) !== -1; } );
		var renewed = false;
		var mark = vals( cookies, 'map_refusal_mark' + sfx ).some( function( v ) { return /^rp?$/.test( v ); } );
		var bblk = ( b0 && !b0.fail ) ? findBlock( b0, genOf( ctx ) ) : null;
		var hadDenied = function( p ) { return !!bblk && !!bblk[p.L] && bblk[p.L].indexOf( p.v ) !== -1 && !!blk[p.other] && blk[p.other].indexOf( p.v ) !== -1; };
		if( mark && vals( cookies, 'map_accepted_something_cookie_policy' + sfx ).indexOf( '-1' ) !== -1 && ( blk.s || blk.k ) )
		{
			[].concat( blk.s || [], blk.k || [] ).forEach( function( id ) { if( hadDenied( idList( String( id ), false ) ) ) return; deny( id, hImp ); renewed = true; } );
		}
		Object.keys( cookies ).sort( cmpStr ).forEach( function( n ) {
			var id = legacyId( n, gen );
			if( id === null || foreign( n ).indexOf( '-1' ) === -1 ) return;
			var p = idList( id, false );
			if( bblk && bblk[p.L] && bblk[p.L].indexOf( p.v ) !== -1 && blk[p.other] && blk[p.other].indexOf( p.v ) !== -1 ) return;
			if( blk[p.L] && blk[p.L].indexOf( p.v ) !== -1 )
			{
				if( !renew ) return;
				var y = hOf( pget( blk.Y, String( p.v ) ) );
				if( y !== undefined && y >= hImp ) return;
				renewed = true;
				ren.push( n );
			}
			deny( id, hImp );
			got.push( n );
		} );
		if( renewed && blk.a && blk.a.indexOf( 'n' ) !== -1 && blk.a.charAt( 0 ) !== 'y' ) denyFor( blk, 'X', 'a', hOf( pget( blk.X, 'a' ) ), hImp );
		var kx = hImp === h6 && ( ctx.prevConv === true || ( ctx.prevAlone === true && ld !== null && addMonths( ld, 6 ) > now && addMonths( ld, 6 ) < h6 ) );
		var hK = kx && ctx.prevConv !== true ? addMonths( ld, 6 ) : hImp;
		[ 'g', 'm', 'l' ].forEach( function( L ) {
			var n = CM_NAMES[L] + sfx, seen = cmParse( foreign( n ), CM_KEYS[L] ), changed = false;
			if( seen === null ) return;
			for( var i = 0; i < seen.length; i++ )
			{
				if( seen.charAt( i ) === '0' && ( blk[L] || '' ).charAt( i ) === '0' && ( hImp !== h6 || kx ) )
				{
					var y0 = pget( blk.Y, cmTok( L, i ) ) !== undefined ? pget( blk.Y, cmTok( L, i ) ) : hOf( pget( blk.X, L ) );
					if( y0 === undefined || y0 < hK ) { denyFor( blk, 'Y', cmTok( L, i ), y0, hK ); changed = true; }
					continue;
				}
				if( seen.charAt( i ) !== '0' || ( blk[L] || '' ).charAt( i ) === '0' ) continue;
				blk[L] = cmSet( blk[L], L, CM_KEYS[L][i], false );
				denyFor( blk, 'Y', cmTok( L, i ), pget( blk.Y, cmTok( L, i ) ) !== undefined ? pget( blk.Y, cmTok( L, i ) ) : hOf( pget( blk.X, L ) ), hImp );
				changed = true;
			}
			if( changed ) got.push( n );
		} );
		var fe = cmExtra( foreign( CM_NAMES.g + sfx ) );
		if( fe )
		{
			var ne = extraMerge( blk.e, fe, true );
			if( JSON.stringify( ne ) !== JSON.stringify( blk.e || null ) ) { blk.e = ne; if( got.indexOf( CM_NAMES.g + sfx ) === -1 ) got.push( CM_NAMES.g + sfx ); }
		}
		var dropped = function( ch ) { return !!bblk && ( bblk.r || '' ).indexOf( ch ) !== -1 && ( blk.r || '' ).indexOf( ch ) === -1; };
		var rn = 'map_refusal_mark' + sfx, letters = foreign( rn ).filter( function( v ) { return /^(rp|r|p)$/.test( v ); } ).join( '' ).split( '' ).filter( function( ch ) { return !dropped( ch ); } ).join( '' ) + ( blk.r || '' );
		var r = ( letters.indexOf( 'r' ) !== -1 ? 'r' : '' ) + ( letters.indexOf( 'p' ) !== -1 ? 'p' : '' );
		if( r && r !== blk.r ) { blk.r = r; denyFor( blk, 'X', 'r', hOf( pget( blk.X, 'r' ) ), hImp ); got.push( rn ); }
		[ [ 'O', 'map_ccpa_optout' ], [ 'L', 'map_ccpa_limit' ], [ 'F', 'map_ccpa_prof' ], [ 'R', 'map_us_refusal' ], [ 'A', 'map_us_reapply' ] ].forEach( function( p ) {
			var f = foreign( p[1] ).filter( function( x ) { return USA_PAT[ p[1] ].test( x ); } ).map( function( x ) {
				var t = {}; usaToField( t, p[0], x, now ); return legacyUsaValue( t, p[0] );
			} );
			if( !f.length ) return;
			var mine = has( sec, p[0] ) ? legacyUsaValue( sec, p[0] ) : null;
			var best = usaPick( p[1], ( mine !== null ? [ mine ] : [] ).concat( f ) );
			if( best === mine ) return;
			var w = { O: 'P', L: 'M', F: 'G' }[ p[0] ], t = {}, wn = { O: 'map_ccpa_optout_wd', L: 'map_ccpa_limit_wd', F: 'map_ccpa_prof_wd' }[ p[0] ];
			usaToField( t, p[0], best, now );
			var reqT = p[0] === 'O' ? t.O[0] : ( p[0] === 'R' ? t.R.t : t[ p[0] ] );
			var byForm = !!w && has( sec, w ) && has( bsec, w ) && canon( bsec[w] ) === canon( sec[w] ) && !vals( cookies, wn ).length;
			var fresh = !!w && has( sec, w ) && !( has( bsec, w ) && canon( bsec[w] ) === canon( sec[w] ) );
			if( w && has( sec, w ) && ( sec[w] > reqT || ( fresh && sec[w] === reqT ) ) && !byForm ) return;
			var pw = w ? vals( cookies, wn ).filter( function( x ) { return /^\d{9,11}$/.test( x ); } ).map( Number ) : [];
			if( w && !has( sec, w ) && pw.some( function( x ) { return x > reqT; } ) ) return;
			usaToField( sec, p[0], best, now );
			got.push( p[1] );
			if( w && has( sec, w ) && ( byForm || !( sec[w] > reqT ) ) ) { delete sec[w]; pdel( sec, 'X', w ); }
		} );
		var served = false;
		[ [ 'P', 'map_ccpa_optout_wd', 'O', 'map_ccpa_optout' ], [ 'M', 'map_ccpa_limit_wd', 'L', 'map_ccpa_limit' ], [ 'G', 'map_ccpa_prof_wd', 'F', 'map_ccpa_prof' ] ].forEach( function( q ) {
			if( !has( sec, q[2] ) || vals( cookies, q[3] ).length ) return;
			if( !has( bsec, q[2] ) ) return;
			var f = foreign( q[1] ).filter( function( x ) { return USA_PAT[ q[1] ].test( x ); } );
			if( !f.length ) return;
			var t = {};
			usaToField( t, q[0], usaPick( q[1], f ), now );
			if( !( t[ q[0] ] > ( q[2] === 'O' ? sec.O[0] : sec[ q[2] ] ) ) ) return;
			usaToField( sec, q[0], usaPick( q[1], f ), now );
			delete sec[ q[2] ];
			pdel( sec, 'X', q[2] );
			if( q[2] === 'O' ) { delete sec.E; pdel( sec, 'X', 'E' ); }
			served = true;
		} );
		var fwd = foreign( 'map_ccpa_optout_wd' ).filter( function( x ) { return USA_PAT.map_ccpa_optout_wd.test( x ); } );
		if( !has( sec, 'O' ) && !has( sec, 'P' ) && fwd.length ) { usaToField( sec, 'P', usaPick( 'map_ccpa_optout_wd', fwd ), now ); got.push( 'map_ccpa_optout_wd' ); }
		var fx = foreign( 'map_ccpa_optout_ex' ).filter( function( x ) { return USA_PAT.map_ccpa_optout_ex.test( x ); } );
		if( sec.E && bsec.E && vals( cookies, 'map_ccpa_optout' ).length && !vals( cookies, 'map_ccpa_optout_ex' ).length )
		{
			delete sec.E;
			pdel( sec, 'X', 'E' );
			got.push( 'map_ccpa_optout_ex' );
		}
		else if( sec.E && fx.length )
		{
			var e = sec.E.filter( function( t ) { return fx.every( function( x ) { return x.split( '.' ).indexOf( t ) !== -1; } ); } );
			if( e.length !== sec.E.length ) { if( e.length ) sec.E = e; else { delete sec.E; pdel( sec, 'X', 'E' ); } got.push( 'map_ccpa_optout_ex' ); }
		}
		if( !got.length && !renewed && !served ) return { c: c, imported: [] };
		if( blk.Y ) blk.Y.sort( function( x, y ) { return cmpStr( x[0], y[0] ); } );
		bump( o );
		return { c: normC( o, now ), imported: got.sort( cmpStr ), served: served, renewedOnly: ren, datedBy: ( ld !== null && got.length ) ? ( ldOwn ? 'map_last_c_m_date' + sfx : dn ) : null, formMark: ( fmark && got.length ) ? fmark : null };
	}

	function prevDate( cookies, gsfx ) {
		var ld = null;
		[ 'map_last_c_m_date', 'map_last_c_m_date' + gsfx ].forEach( function( n ) { vals( cookies, n ).forEach( function( v ) { var x = parseIso( v ); if( x !== null && ( ld === null || x > ld ) ) ld = x; } ); } );
		return ld;
	}

	function prevOverrides( c, cookies, psfx ) {
		var first = function( n ) { var v = vals( cookies, n ); return v.length ? v[0] : null; };
		if( !ACC_NAMES.some( function( n ) { return first( n + psfx ) === '1'; } ) ) return false;
		var w = first( 'map_gpc_consent' + psfx );
		if( w !== null && [ 'map_last_c_m_date', 'map_last_c_m_date' + psfx ].some( function( n ) { return vals( cookies, n ).indexOf( w ) !== -1; } ) ) return false;
		var sec = ( c && !c.fail && c.sec ) ? c.sec : {}, u = {};
		[ [ 'O', 'map_ccpa_optout' ], [ 'P', 'map_ccpa_optout_wd' ], [ 'R', 'map_us_refusal' ] ].forEach( function( p ) {
			var vs = vals( cookies, p[1] ).filter( function( x ) { return USA_PAT[ p[1] ].test( x ); } );
			if( has( sec, p[0] ) ) vs.push( legacyUsaValue( sec, p[0] ) );
			u[ p[1] ] = usaPick( p[1], vs );
		} );
		var r = u.map_us_refusal, wd = u.map_ccpa_optout_wd;
		return r !== null && !( wd !== null && parseInt( wd, 10 ) >= parseInt( r, 10 ) ) && !optoutHolds( u );
	}

	function prevImport( c, cookies, ctx ) {
		var none = { c: c, imported: [], adopted: null };
		if( !has( ctx, 'prevGen' ) || ( c && c.fail ) ) return none;
		var pg = normGen( ctx.prevGen ), gen = normGen( ctx.gen ), now = ctx.now;
		if( pg === gen ) return none;
		var psfx = pg ? '_' + pg : '', sfx = gen ? '_' + gen : '', g36 = genOf( ctx );
		var o = c, got = [], blk0 = ( c && !c.fail ) ? findBlock( c, g36 ) : null, ld = prevDate( cookies, psfx );
		var stale = ld !== null && addMonths( ld, 6 ) <= now;
		var due = !( blk0 && has( blk0, 'v' ) && !( ld !== null && ld > blk0.v ) ) && !stale;
		var later = !!blk0 && has( blk0, 'd' ) && !( has( blk0, 'i' ) && blk0.i === blk0.d ) && !has( blk0, 'o' ) && ld !== null && ld <= blk0.d;
		if( stale && !( blk0 && has( blk0, 'v' ) && blk0.v >= addMonths( ld, 6 ) ) ) { due = true; ld = null; later = false; }
		var onlyImp = !!blk0 && ld !== null && ( blk0.a || '--' ).indexOf( 'y' ) === -1 && ![ 'd', 'c', 'w', 'f' ].some( function( L ) { return has( blk0, L ); } )
			&& [].concat( blk0.X || [], blk0.Y || [] ).every( function( p ) { return !( p[1] > addMonths( ld, 6 ) ); } );
		var headD = !due && onlyImp && ctx.gpc === true && has( blk0, 'v' ) && blk0.v === ld && ( blk0.a || '--' ) !== 'nn' && prevOverrides( c, cookies, psfx );
		if( headD && ctx.prevHead === true ) due = true;
		var alone = !Object.keys( cookies ).some( function( n ) { var m = /^map_accepted_(?:all|something)_cookie_policy(.*)$/.exec( n ); return !!m && [ psfx, sfx, pg ? '__' + pg : psfx, gen ? '__' + gen : sfx ].indexOf( m[1] ) === -1; } );
		if( due )
		{
			var vk = {}, one = function( n ) { return vals( cookies, n ).indexOf( '-1' ) !== -1; };
			ACC_NAMES.forEach( function( n ) { if( one( n + psfx ) ) vk[ n + sfx ] = '-1'; } );
			Object.keys( cookies ).forEach( function( n ) { var id = legacyId( n, pg ); if( id !== null && one( n ) ) vk[ 'map_cookie_' + id + sfx ] = '-1'; } );
			[ 'g', 'm', 'l' ].forEach( function( L ) {
				var seen = cmParse( vals( cookies, CM_NAMES[L] + psfx ), CM_KEYS[L] ), deny = [];
				for( var i = 0; seen !== null && i < seen.length; i++ ) if( seen.charAt( i ) === '0' ) deny.push( CM_KEYS[L][i] + ':false' );
				if( deny.length ) vk[ CM_NAMES[L] + sfx ] = deny.join( '|' );
			} );
			var full = ACC_NAMES.every( function( n ) { return one( n + psfx ); } );
			var conv = ctx.gpc === true && !full && ACC_NAMES.some( function( n ) { return one( n + psfx ); } ) && prevOverrides( c, cookies, psfx );
			if( conv )
			{
				ACC_NAMES.forEach( function( n ) { vk[ n + sfx ] = '-1'; } );
				Object.keys( cookies ).forEach( function( n ) { var id = legacyId( n, pg ); if( id !== null ) vk[ 'map_cookie_' + id + sfx ] = '-1'; } );
				[ 'g', 'm', 'l' ].forEach( function( L ) {
					var seen = cmParse( vals( cookies, CM_NAMES[L] + psfx ), CM_KEYS[L] ) || '', deny = [];
					for( var i = 0; i < CM_KEYS[L].length; i++ ) if( CM_GOVERNED.indexOf( CM_KEYS[L][i] ) !== -1 && ( ( i < seen.length && seen.charAt( i ) !== '-' ) || ( L === 'g' && ctx.consentMode === true ) ) ) deny.push( CM_KEYS[L][i] + ':false' );
					if( deny.length ) vk[ CM_NAMES[L] + sfx ] = deny.join( '|' );
				} );
			}
			if( later )
			{
				ACC_NAMES.forEach( function( n, i ) { if( ( blk0.a || '--' ).charAt( i ) === 'y' ) delete vk[ n + sfx ]; } );
				Object.keys( vk ).forEach( function( n ) { var id = legacyId( n, gen ); if( id !== null ) { var p = idList( id, false ); if( p && ( blk0[ p.other ] || [] ).indexOf( p.v ) !== -1 ) delete vk[n]; } } );
				[ 'g', 'm', 'l' ].forEach( function( L ) {
					if( !has( vk, CM_NAMES[L] + sfx ) ) return;
					var keep = vk[ CM_NAMES[L] + sfx ].split( '|' ).filter( function( p ) { var i = CM_KEYS[L].indexOf( p.split( ':' )[0] ); return ( blk0[L] || '' ).charAt( i ) !== '1'; } );
					if( keep.length ) vk[ CM_NAMES[L] + sfx ] = keep.join( '|' ); else delete vk[ CM_NAMES[L] + sfx ];
				} );
			}
			if( Object.keys( vk ).length )
			{
				if( ld !== null ) vk[ ( ctx.shield || gen === '' ) ? 'map_last_c_m_date' : 'map_last_c_m_date' + sfx ] = isoOf( ld );
				var ix = {};
				Object.keys( ctx ).forEach( function( k ) { ix[k] = ctx[k]; } );
				ix.prevImport = true;
				ix.prevFull = full || conv;
				ix.prevConv = conv;
				ix.prevAlone = alone;
				var r = blk0 ? importForeign( { c: c, t: null }, vk, ix, c ) : importBare( c, vk, ix, c, null );
				var o1 = ( r.c && !r.c.fail ) ? clone( r.c ) : null, b = o1 ? findBlock( o1, g36 ) : null, ch = r.imported.length > 0 || r.c !== c;
				var hp = ( !conv && ld !== null && ld <= now && addMonths( ld, 6 ) > now && addMonths( ld, 6 ) < addMonths( now, 6 ) ) ? addMonths( ld, 6 ) : addMonths( now, 6 );
				if( alone && b && b.a && b.a.charAt( 0 ) !== 'y' && ACC_NAMES.some( function( n, i ) { return vk[ n + sfx ] === '-1' && b.a.charAt( i ) === 'n'; } ) )
				{
					var xa = pget( b.X, 'a' ) !== undefined ? pget( b.X, 'a' ) : b.h;
					if( xa === undefined || xa < hp ) { pset( b, 'X', 'a', hp ); if( !ch ) bump( o1 ); ch = true; }
				}
				if( ch && b )
				{
					o = o1;
					b.v = ld !== null ? ld : now;
					if( conv && !has( b, 'd' ) ) { b.d = now; if( !has( b, 'h' ) ) b.h = addMonths( now, 6 ); }
					got = r.imported.filter( function( n ) { return n.indexOf( 'map_last_c_m_date' ) !== 0; } );
				}
			}
		}
		var adopted = null, ad = ctx.adopt;
		if( ad && typeof ad === 'object' && ad.done !== true && ( ad.decided === 'law' || ad.decided === 'reapply' || ad.decided === 'none' ) )
		{
			adopted = ad.decided;
			if( adopted !== 'none' )
			{
				o = ( o && !o.fail ) ? clone( o ) : { v: 1, sec: {}, blocks: [] };
				usaToField( o.sec, adopted === 'law' ? 'R' : 'A', String( floorS( now ) ), now );
				bump( o );
				got.push( adopted === 'law' ? 'map_us_refusal' : 'map_us_reapply' );
			}
		}
		else if( ad && typeof ad === 'object' && ad.done !== true && typeof ad.before === 'number' && isFinite( ad.before ) && Math.floor( ad.before ) === ad.before && ad.before > 0 && ( ad.law === true || ad.reapplyOn === true ) && ( ad.law === true || ad.usNoblock === true || ad.geoOut === true ) )
		{
			var sec = ( o && !o.fail ) ? o.sec : {};
			var usa = USA.some( function( p ) { return has( sec, p[0] ) || vals( cookies, p[1] ).length > 0; } );
			var dt = prevDate( cookies, psfx );
			var full = ACC_NAMES.every( function( n ) { var v = vals( cookies, n + psfx ); return v.length > 0 && v[0] === '-1'; } );
			if( full && dt !== null && dt < ad.before * 1000 && !usa && ctx.gpc !== true && ad.geoOut !== true )
			{
				if( ad.law === true || ad.usNoblock === true )
				{
					o = ( o && !o.fail ) ? clone( o ) : { v: 1, sec: {}, blocks: [] };
					adopted = ad.law === true ? 'law' : 'reapply';
					usaToField( o.sec, adopted === 'law' ? 'R' : 'A', String( floorS( now ) ), now );
					bump( o );
					got.push( adopted === 'law' ? 'map_us_refusal' : 'map_us_reapply' );
				}
			}
			else adopted = 'none';
		}
		if( o !== c ) o = normC( o, now );
		return { c: o, imported: got.sort( cmpStr ), adopted: adopted, headD: headD };
	}

	function cachedView( cfg, obj, cookies, ctx ) {
		var out = {};
		Object.keys( cookies || {} ).forEach( function( n ) { out[n] = cookies[n]; } );
		if( !has( ctx, 'fixedGen' ) ) return out;
		var fg = normGen( ctx.fixedGen ), gen = normGen( ctx.gen ), c = obj ? obj.c : null;
		if( fg === gen || fg === '' || pageMode( cfg, obj, ctx ) ) return out;
		var fx = {};
		Object.keys( ctx ).forEach( function( k ) { fx[k] = ctx[k]; } );
		fx.gen = fg;
		var cc = ( c && !c.fail ) ? c : null, pend = !( c && c.fail ) && traceOpen( cc, obj ? obj.t || null : null, fx ), fsfx = '_' + fg, psfx = gen ? '_' + gen : '';
		var mir = ACC_NAMES.filter( function( n ) { return vals( cookies || {}, n + fsfx ).indexOf( '-1' ) !== -1; } );
		if( !pend && !mir.length && !findBlock( cc, genOf( fx ) ) ) return out;
		var nm = findBlock( cc, genOf( fx ) ) ? todayNames( { c: cc, t: obj.t || null }, fx ) : {};
		var read = function( n ) { var v = vals( out, n ); return v.length ? v[0] : null; };
		var refused = function( n ) { return pend || mir.indexOf( n ) !== -1 || ( has( nm, n + fsfx ) && nm[ n + fsfx ].v === '-1' ); };
		ACC_NAMES.forEach( function( n ) { if( refused( n ) ) out[ n + psfx ] = '-1'; } );
		if( refused( ACC_NAMES[1] ) ) Object.keys( out ).forEach( function( n ) { if( legacyId( n, gen ) !== null && vals( out, n ).indexOf( '1' ) !== -1 ) out[n] = '-1'; } );
		Object.keys( nm ).forEach( function( n ) { var id = legacyId( n, fg ); if( id !== null && nm[n].v === '-1' ) out[ 'map_cookie_' + id + psfx ] = '-1'; } );
		[ 'g', 'm', 'l' ].forEach( function( L ) {
			var deny = [];
			if( pend && L === 'g' && ctx.consentMode === true ) deny = CM_KEYS.g.slice( 0, 4 );
			if( !has( nm, CM_NAMES[L] + fsfx ) && !deny.length ) return;
			if( has( nm, CM_NAMES[L] + fsfx ) ) nm[ CM_NAMES[L] + fsfx ].v.split( '|' ).forEach( function( p ) { var q = p.split( ':' ); if( CM_KEYS[L].indexOf( q[0] ) !== -1 && q[1] === 'false' && deny.indexOf( q[0] ) === -1 ) deny.push( q[0] ); } );
			if( !deny.length ) return;
			var cur = read( CM_NAMES[L] + psfx ), pairs = ( isStr( cur ) && cur !== '' ) ? cur.split( '|' ) : [];
			deny.forEach( function( k ) {
				var i = -1;
				pairs.forEach( function( p, j ) { if( p.split( ':' )[0] === k ) i = j; } );
				if( i === -1 ) pairs.push( k + ':false' ); else pairs[i] = k + ':false';
			} );
			out[ CM_NAMES[L] + psfx ] = pairs.join( '|' );
		} );
		var ov = { map_ccpa_optout: has( nm, 'map_ccpa_optout' ) ? nm.map_ccpa_optout.v : null, map_ccpa_optout_wd: has( nm, 'map_ccpa_optout_wd' ) ? nm.map_ccpa_optout_wd.v : null };
		if( ov.map_ccpa_optout !== null && optoutHolds( ov ) && read( 'map_ccpa_optout' ) === null ) out.map_ccpa_optout = ov.map_ccpa_optout;
		[ 'map_us_refusal', 'map_us_reapply' ].forEach( function( n ) { if( has( nm, n ) && read( n ) === null ) out[n] = nm[n].v; } );
		return out;
	}

	function fixedGenOf( c, cookies, pageGen, t ) {
		var pg = normGen( pageGen ), floor = pg === '' ? 0 : parseInt( pg, 10 ), gs = [];
		var keep = function( n ) { var s = normGen( String( n ) ); if( s !== '' && parseInt( s, 10 ) > floor ) gs.push( parseInt( s, 10 ) ); };
		if( c && !c.fail && Array.isArray( c.blocks ) ) c.blocks.forEach( function( b ) { if( isStr( b.gen ) && b.gen !== '' ) keep( dec36( b.gen ) ); } );
		if( !gs.length ) Object.keys( cookies || {} ).forEach( function( n ) {
			var m = /^map_accepted_(?:all|something)_cookie_policy_([1-9][0-9]{0,11})$/.exec( n );
			if( m && vals( cookies, n ).length ) keep( parseInt( m[1], 10 ) );
		} );
		if( !gs.length && t && !t.fail && Array.isArray( t.p ) ) t.p.forEach( function( tr ) { if( isStr( tr.gen ) && tr.gen !== '' ) keep( dec36( tr.gen ) ); } );
		return gs.length ? String( Math.min.apply( null, gs ) ) : null;
	}

	function ctxFromConfig( cfg, env ) {
		var c = ( cfg && typeof cfg === 'object' && !Array.isArray( cfg ) ) ? cfg : {}, e = ( env && typeof env === 'object' && !Array.isArray( env ) ) ? env : {};
		var out = { gen: normGen( c.cookie_reset_timestamp ), now: ( typeof e.now === 'number' && isFinite( e.now ) ) ? Math.floor( e.now ) : 0 };
		if( has( c, 'consent_prev_gen' ) ) out.prevGen = normGen( c.consent_prev_gen );
		if( has( e, 'fixedGen' ) && normGen( e.fixedGen ) !== '' ) out.fixedGen = normGen( e.fixedGen );
		out.consentMode = c.enable_cmode_v2 === true;
		out.ccpaTab = c.ccpa_tab === true;
		var d = isStr( c.cookie_domain ) ? c.cookie_domain.toLowerCase() : '', host = isStr( e.host ) ? e.host.toLowerCase() : '';
		if( d.charAt( 0 ) === '.' ) d = d.slice( 1 );
		var applies = d !== '' && host !== '' && ( host === d || ( host.length > d.length && host.slice( -( d.length + 1 ) ) === '.' + d ) );
		out.cookieDomain = applies;
		out.cookieDomainOffHost = d !== '' && !applies;
		out.shield = e.shield === true;
		out.gpc = e.gpc === true;
		out.services = Array.isArray( e.services ) ? e.services.filter( function( id ) { return isStr( id ) && /^(?:[0-9]{1,9}|_c[0-9]{1,9})$/.test( id ); } ) : [];
		var map = function( x ) { return !!x && typeof x === 'object' && !Array.isArray( x ) && Object.keys( x ).length > 0; };
		if( map( e.cmNoSwitches ) ) out.cmNoSwitches = e.cmNoSwitches;
		if( map( e.adopt ) ) out.adopt = e.adopt;
		if( e.prevHead === true ) out.prevHead = true;
		return out;
	}

	function mirror( obj, ctx, cookies, prev ) {
		var r = mirrorAll( obj, ctx );
		if( !cookies ) return r;
		var set = {}, gen = normGen( ctx.gen ), sfx = gen ? '_' + gen : '';
		var acc = [ 'map_accepted_all_cookie_policy' + sfx, 'map_accepted_something_cookie_policy' + sfx ];
		var before = prev !== undefined ? mirrorAll( { c: prev, t: null }, ctx ).set : null;
		Object.keys( r.set ).forEach( function( n ) {
			var v = vals( cookies, n ), same = v.some( function( x ) { return x === r.set[n].v; } );
			if( same && acc.indexOf( n ) !== -1 ) same = !!before && has( before, n ) && before[n].exp === r.set[n].exp;
			if( !same ) set[n] = r.set[n];
		} );
		return { set: set, del: r.del.filter( function( n ) { return vals( cookies, n ).length > 0; } ) };
	}

	function mirrorAll( obj, ctx ) {
		var set = {}, del = [], now = ctx.now, gen = normGen( ctx.gen ), sfx = gen ? '_' + gen : '';
		var c = obj ? obj.c : null;
		var names = [ 'map_accepted_all_cookie_policy' + sfx, 'map_accepted_something_cookie_policy' + sfx ];
		if( c && c.fail )
		{
			failRefusal( set, sfx, now );
			return { set: set, del: del };
		}
		var blk = findBlock( c, genOf( ctx ) ), sec = ( c && c.sec ) || {};
		var acc = acceptedOf( blk );
		names.forEach( function( n, i ) { if( acc[i] && acc[i].v === '-1' ) set[n] = { v: acc[i].v, exp: acc[i].exp }; else del.push( n ); } );
		USA.forEach( function( p ) {
			var x = pget( sec.X, p[0] );
			if( has( sec, p[0] ) ) set[ p[1] ] = { v: legacyUsaValue( sec, p[0] ), exp: x === undefined ? null : x };
			else del.push( p[1] );
		} );
		return { set: set, del: del.sort( cmpStr ) };
	}

	function exportSave( cookies, ctx ) {
		var gen = normGen( ctx.gen ), sfx = gen ? '_' + gen : '';
		var one = function( n ) { var v = vals( cookies, n ); return v.length ? v[0] : null; };
		var all = one( ACC_NAMES[0] + sfx ), some = one( ACC_NAMES[1] + sfx ), cm = one( CM_NAMES.g + sfx );
		var ov = { map_ccpa_optout: one( 'map_ccpa_optout' ), map_ccpa_optout_wd: one( 'map_ccpa_optout_wd' ), map_ccpa_optout_ex: one( 'map_ccpa_optout_ex' ) };
		if( !optoutHolds( ov ) || ( ( all !== null || some !== null ) && cm !== null ) || googleTokened( ov, ctx, cookies ) ) return null;
		return { kind: 'plain', sets: [ [ CM_NAMES.g + sfx, CM_KEYS.g.slice( 0, 4 ).map( function( k ) { return k + ':false'; } ).join( '|' ), 180 ] ] };
	}

	function googleTokened( ov, ctx, src ) { var kept = optoutKept( ov, ctx, src ); return CM_KEYS.g.slice( 0, 4 ).some( function( k ) { return !!kept[k]; } ); }

	function pruneExceptionsSave( view, cookies, ctx, pending ) {
		var gen = normGen( ctx.gen ), sfx = gen ? '_' + gen : '', pat = USA_PAT.map_ccpa_optout_ex;
		var one = function( src, n ) { var v = vals( src || {}, n ); return v.length ? v[0] : null; };
		var ov = { map_ccpa_optout: one( view, 'map_ccpa_optout' ), map_ccpa_optout_wd: one( view, 'map_ccpa_optout_wd' ) };
		if( !optoutHolds( ov ) ) return null;
		var toks = function( e ) { return ( isStr( e ) && pat.test( e ) ) ? e.split( '.' ) : []; };
		var gone = function( tk ) { return tk.charAt( 0 ) === 'c' ? ( pending !== true && one( view, 'map_cookie_' + tk.slice( 1 ) + sfx ) !== '1' ) : !optoutKeyGranted( view, tk.slice( 1 ), sfx ); };
		var mine = toks( one( view, 'map_ccpa_optout_ex' ) ), phys = toks( one( cookies, 'map_ccpa_optout_ex' ) );
		if( !mine.concat( phys ).some( gone ) ) return null;
		var kept = mine.filter( function( tk ) { return !gone( tk ); } );
		return { kind: 'plain', sets: [ [ 'map_ccpa_optout_ex', kept.join( '.' ), kept.length ? 400 : 0 ] ] };
	}

	function optoutForeignGrant( view, cookies, ctx ) {
		var gen = normGen( ctx.gen ), sfx = gen ? '_' + gen : '', pat = USA_PAT.map_ccpa_optout_ex;
		var one = function( src, n ) { var v = vals( src || {}, n ); return v.length ? v[0] : null; };
		if( !optoutHolds( { map_ccpa_optout: one( view, 'map_ccpa_optout' ), map_ccpa_optout_wd: one( view, 'map_ccpa_optout_wd' ) } ) ) return false;
		var e = one( view, 'map_ccpa_optout_ex' ), toks = ( isStr( e ) && pat.test( e ) ) ? e.split( '.' ) : [];
		var foreignOne = function( n ) { return vals( cookies || {}, n ).indexOf( '1' ) !== -1; };
		if( ACC_NAMES.some( function( n ) { return foreignOne( n + sfx ); } ) ) return true;
		var sv = ( ctx && Array.isArray( ctx.services ) ) ? ctx.services : [];
		return sv.some( function( id ) { return toks.indexOf( 'c' + id ) === -1 && foreignOne( 'map_cookie_' + id + sfx ); } );
	}

	function refusalRenewDue( names, ctx ) {
		if( !names || typeof names !== 'object' ) return false;
		var gen = normGen( ctx.gen ), sfx = gen ? '_' + gen : '', pat = USA_PAT.map_ccpa_optout_ex;
		var one = function( n ) { return ( has( names, n ) && names[n] && isStr( names[n].v ) ) ? names[n].v : null; };
		if( !optoutHolds( { map_ccpa_optout: one( 'map_ccpa_optout' ), map_ccpa_optout_wd: one( 'map_ccpa_optout_wd' ) } ) ) return false;
		var e = one( 'map_ccpa_optout_ex' ), toks = ( isStr( e ) && pat.test( e ) ) ? e.split( '.' ) : [];
		var sv = ( ctx && Array.isArray( ctx.services ) ) ? ctx.services : [], lim = ctx.now + 180 * DAY;
		var list = ACC_NAMES.map( function( n ) { return n + sfx; } ).concat( sv.filter( function( id ) { return !( toks.indexOf( 'c' + id ) !== -1 && one( 'map_cookie_' + id + sfx ) === '1' ); } ).map( function( id ) { return 'map_cookie_' + id + sfx; } ) );
		if( list.some( function( n ) { return one( n ) === '-1' && typeof names[n].exp === 'number' && names[n].exp < lim; } ) ) return true;
		var cn = CM_NAMES.g + sfx, cv = one( cn ), st = {}, four = CM_KEYS.g.slice( 0, 4 );
		if( cv === null ) return false;
		cv.split( '|' ).forEach( function( pair ) { var q = pair.split( ':' ); if( q.length === 2 ) st[ q[0] ] = q[1]; } );
		return four.some( function( k ) { return st[k] === 'false'; } ) && !four.some( function( k ) { return st[k] === 'true'; } ) && typeof names[cn].exp === 'number' && names[cn].exp < lim;
	}

	function reconcileSave( view, cookies, ctx, names ) {
		var gen = normGen( ctx.gen ), sfx = gen ? '_' + gen : '', pat = USA_PAT.map_ccpa_optout_ex;
		var one = function( src, n ) { var v = vals( src || {}, n ); return v.length ? v[0] : null; };
		if( !optoutHolds( { map_ccpa_optout: one( view, 'map_ccpa_optout' ), map_ccpa_optout_wd: one( view, 'map_ccpa_optout_wd' ) } ) ) return null;
		var e = one( view, 'map_ccpa_optout_ex' ), toks = ( isStr( e ) && pat.test( e ) ) ? e.split( '.' ) : [];
		var sv = ( ctx && Array.isArray( ctx.services ) ) ? ctx.services : [];
		var ex = function( id ) { return toks.indexOf( 'c' + id ) !== -1 && one( view, 'map_cookie_' + id + sfx ) === '1'; };
		var need = one( view, ACC_NAMES[0] + sfx ) !== '-1' || one( view, ACC_NAMES[1] + sfx ) !== '-1' ||
			sv.some( function( id ) { return one( view, 'map_cookie_' + id + sfx ) === '1' && !ex( id ); } ) || optoutForeignGrant( view, cookies, ctx );
		var renew = !need && refusalRenewDue( names, ctx );
		if( !need && !renew ) return null;
		var sets = [ [ ACC_NAMES[0] + sfx, '-1', 180 ], [ ACC_NAMES[1] + sfx, '-1', 180 ] ];
		sv.forEach( function( id ) { if( !ex( id ) ) sets.push( [ 'map_cookie_' + id + sfx, '-1', 180 ] ); } );
		var mk = one( view, 'map_refusal_mark' + sfx ), rm = 'r' + ( ( isStr( mk ) && /^(rp|r|p)$/.test( mk ) && mk.indexOf( 'p' ) !== -1 ) ? 'p' : '' ), mn = 'map_refusal_mark' + sfx;
		var mkShort = !!names && typeof names === 'object' && has( names, mn ) && !!names[mn] && typeof names[mn].exp === 'number' && names[mn].exp < ctx.now + 180 * DAY;
		if( mk !== rm || mkShort ) sets.push( [ mn, rm, 180 ] );
		return renew ? { kind: 'whole', sets: sets, unlisted: false, renew: true } : { kind: 'whole', sets: sets, unlisted: false };
	}

	function refusalSignalsSave( cookies, ctx ) {
		var gen = normGen( ctx.gen ), sfx = gen ? '_' + gen : '';
		var one = function( n ) { var v = vals( cookies, n ); return v.length ? v[0] : null; };
		var cm = one( CM_NAMES.g + sfx ), st = {};
		var ov = { map_ccpa_optout: one( 'map_ccpa_optout' ), map_ccpa_optout_wd: one( 'map_ccpa_optout_wd' ), map_ccpa_optout_ex: one( 'map_ccpa_optout_ex' ) };
		if( !optoutHolds( ov ) ) return null;
		if( isStr( cm ) ) cm.split( '|' ).forEach( function( pair ) { var q = pair.split( ':' ); st[ q[0] ] = q[1] === 'true'; } );
		var kept = optoutKept( ov, ctx, cookies ), keys = CM_KEYS.g.slice( 0, 4 ).filter( function( k ) { return st[k] !== false && kept[k] !== 'c' && !( kept[k] && st[k] === true ); } );
		return keys.length ? { kind: 'plain', sets: [ [ CM_NAMES.g + sfx, keys.join( ':false|' ) + ':false', 180 ] ] } : null;
	}

	function optoutKeyGranted( view, key, sfx ) {
		var L = key.indexOf( 'clarity_' ) === 0 ? 'l' : ( key.indexOf( 'microsoft_' ) === 0 ? 'm' : 'g' ), raw = vals( view || {}, CM_NAMES[L] + sfx );
		return raw.length > 0 && isStr( raw[0] ) && ( '|' + raw[0] + '|' ).indexOf( '|' + key + ':true|' ) !== -1;
	}

	function optoutHolds( v ) {
		var o = v ? v.map_ccpa_optout : null, w = v ? v.map_ccpa_optout_wd : null;
		var m = isStr( o ) ? /^(\d{9,11})\.(\d{9,11})$/.exec( o ) : null;
		if( !m ) return false;
		return !( isStr( w ) && /^\d{9,11}$/.test( w ) && parseInt( w, 10 ) > parseInt( m[1], 10 ) );
	}

	function optoutKept( v, ctx, src ) {
		var out = {}, e = v ? v.map_ccpa_optout_ex : null, toks = ( isStr( e ) && USA_PAT.map_ccpa_optout_ex.test( e ) ) ? e.split( '.' ) : [];
		toks.forEach( function( t ) { if( t.charAt( 0 ) === 'g' ) out[ t.slice( 1 ) ] = 'g'; } );
		var ns = ctx ? ctx.cmNoSwitches : null, gen = normGen( ctx ? ctx.gen : null ), sfx = gen ? '_' + gen : '', known = CM_KEYS.g.concat( CM_KEYS.m, CM_KEYS.l );
		if( !ns || typeof ns !== 'object' || Array.isArray( ns ) ) return out;
		Object.keys( ns ).forEach( function( vd ) {
			var m = ns[vd];
			if( !m || typeof m !== 'object' || Array.isArray( m ) ) return;
			Object.keys( m ).forEach( function( id ) {
				if( toks.indexOf( 'c' + id ) === -1 || vals( src || {}, 'map_cookie_' + id + sfx )[0] !== '1' || !Array.isArray( m[id] ) ) return;
				m[id].forEach( function( k ) { if( isStr( k ) && known.indexOf( k ) !== -1 ) out[k] = 'c'; } );
			} );
		} );
		return out;
	}

	function viewValues( names ) { var o = {}; Object.keys( names ).forEach( function( n ) { o[n] = names[n].v; } ); return o; }

	function facadeState( obj, cookies, ctx ) {
		var c = obj ? obj.c : null, t = obj ? obj.t : null;
		var ck = mirrorOnly( c, cookies || {}, ctx );
		var c1 = prevImport( c, cookies || {}, ctx ).c;
		var r = ( !( c1 && c1.fail ) && !findBlock( c1, genOf( ctx ) ) ) ? importBare( c1, ck, ctx, undefined, t ) : importForeign( { c: c1, t: t }, ck, ctx );
		return { c: r.c, t: t, pending: traceOpen( c, t, ctx ), mirror: mirrorKept( c, cookies || {}, ctx ), phys: physNames( cookies || {} ) };
	}

	var PHYS_NAMES = [ 'map_banner_variant', 'map_ccpa_renew' ];
	function physNames( cookies ) {
		var out = {};
		PHYS_NAMES.forEach( function( n ) { var v = vals( cookies, n ); if( v.length ) out[n] = v[0]; } );
		return out;
	}

	function facadePending( obj, cookies, ctx ) { return facadeState( obj, cookies, ctx ).pending; }

	function traceOpen( c, t, ctx ) {
		var tr = ownTrace( t, genOf( ctx ) );
		if( !tr ) return false;
		if( has( tr, 't' ) ) return !stamped( c, tr.t, ctx ) && !serverChoice( c, tr.t, ctx );
		if( !c || c.fail || !findBlock( c, genOf( ctx ) ) ) return false;
		return tr.q > ( has( c.sec, 'q' ) ? c.sec.q : 0 );
	}

	function ownTrace( t, g36 ) {
		if( !t || t.fail || !t.p ) return null;
		for( var i = 0; i < t.p.length; i++ ) if( t.p[i].gen === g36 ) return t.p[i];
		return null;
	}

	function serverChoice( c, t, ctx ) {
		var blk = ( c && !c.fail ) ? findBlock( c, genOf( ctx ) ) : null;
		return !!blk && has( blk, 'd' ) && has( c.sec, 'y' ) && c.sec.y === blk.d && blk.d > t;
	}

	function stamped( c, t, ctx ) {
		var blk = ( c && !c.fail ) ? findBlock( c, genOf( ctx ) ) : null, want = [ t, addMonths( t, 6 ), t + D400.ms ], seen = [];
		if( !blk ) return false;
		[ 'd', 'h' ].forEach( function( L ) { if( has( blk, L ) ) seen.push( blk[L] ); } );
		[ blk.X, blk.Y, c.sec.X ].forEach( function( list ) { ( list || [] ).forEach( function( p ) { seen.push( p[1] ); } ); } );
		if( has( blk, 'f' ) ) seen.push( blk.f );
		return seen.some( function( x ) { return want.indexOf( x ) !== -1; } );
	}

	function pendingBlock( blk, ctx ) {
		var o = denialsOnly( blk );
		[ 'g', 'm', 'l' ].forEach( function( L ) {
			var v = ( blk[L] || '' ).replace( /1/g, '0' );
			if( L === 'g' && ctx && ctx.consentMode === true ) { while( v.length < 4 ) v += '-'; v = v.slice( 0, 4 ).replace( /-/g, '0' ) + v.slice( 4 ); }
			v = v.replace( /-+$/, '' );
			if( !v ) return;
			o[L] = v;
			if( pget( blk.X, L ) !== undefined ) pset( o, 'X', L, pget( blk.X, L ) );
		} );
		var e = ( blk.e || [] ).map( function( p ) { return [ p[0], '0' ]; } );
		if( e.length && has( o, 'g' ) ) o.e = e;
		return o;
	}

	function pendingC( c, ctx, now ) {
		if( !c || c.fail ) return c;
		var o = clone( c ), g36 = genOf( ctx );
		o.blocks = o.blocks.map( function( b ) { return b.gen === g36 ? pendingBlock( b, ctx ) : b; } );
		return normC( o, now );
	}

	function facadeNames( s, ctx ) {
		var c = s.pending ? pendingC( s.c, ctx, ctx.now ) : s.c;
		var out = todayNames( { c: c, t: s.t }, ctx, s.pending );
		if( c && !c.fail ) { USA.forEach( function( p ) { if( has( c.sec, p[0] ) ) out[ p[1] ] = { v: legacyUsaValue( c.sec, p[0] ), exp: pget( c.sec.X, p[0] ) === undefined ? null : pget( c.sec.X, p[0] ) }; } ); if( has( c.sec, 'u' ) && !has( out, 'map_user_uuid' ) ) out.map_user_uuid = { v: uToUuid( c.sec.u ), exp: pget( c.sec.X, 'u' ) === undefined ? null : pget( c.sec.X, 'u' ) }; }
		( s.mirror || [] ).forEach( function( n ) { if( !has( out, n ) ) out[n] = { v: '-1', exp: null }; } );
		Object.keys( s.phys || {} ).forEach( function( n ) { if( !has( out, n ) ) out[n] = { v: s.phys[n], exp: null }; } );
		return out;
	}

	function facadeView( obj, cookies, ctx ) {
		var s = facadeState( obj, cookies, ctx );
		return { names: facadeNames( s, ctx ), pending: s.pending };
	}

	function facadeRead( obj, cookies, ctx, name ) {
		var n = facadeNames( facadeState( obj, cookies, ctx ), ctx );
		return has( n, name ) ? n[name].v : null;
	}

	function facadeExists( obj, cookies, ctx, name ) { return facadeRead( obj, cookies, ctx, name ) !== null; }

	var ACC_NAMES = [ 'map_accepted_all_cookie_policy', 'map_accepted_something_cookie_policy' ];

	function facadeWrite( obj, w, cookies, ctx ) {
		var now = ctx.now, gen = normGen( ctx.gen ), sfx = gen ? '_' + gen : '', g36 = genOf( ctx );
		var pv = prevImport( obj ? obj.c : null, cookies || {}, ctx );
		if( obj && pv.c !== obj.c ) obj = { c: pv.c, t: obj.t };
		else if( !obj && pv.c ) obj = { c: pv.c, t: null };
		var c0 = obj ? obj.c : null, t0 = obj ? obj.t : null, cur = ( c0 && !c0.fail ) ? findBlock( c0, g36 ) : null;
		var imp0 = !!cur && has( cur, 'i' ) && has( cur, 'd' ) && cur.i === cur.d, d0 = cur ? cur.d : undefined;
		var kind = ( w.kind === 'whole' || w.kind === 'point' ) ? w.kind : 'plain';
		var a = ( ( cur && cur.a ) || '--' ).split( '' ), names = [], ids = [], cm = {}, extra = null, usa = [], gmt, pass = [], rmark, imark = null;
		var idel = false, ydel = false, wset, bset, uset, fset, tset = [], revoke = [ false, false ], apres = [ a[0] !== '-', a[1] !== '-' ];
		( w.sets || [] ).forEach( function( st ) {
			var n = st[0], v = st[1], del = v === '' || v === null || ( st.length > 2 && st[2] <= 0 );
			if( n === 'map_banner_variant' ) { var pdel0 = v === '' || v === null || ( st.length > 2 && st[2] < 0 ); pass.push( [ n, pdel0 ? null : v, st.length > 2 && st[2] ? st[2] : null ] ); return; }
			if( n === 'map_ccpa_renew' ) { var rdel = v === '' || v === null || ( st.length > 2 && st[2] < 0 ); pass.push( [ n, rdel ? null : v, st.length > 2 && st[2] ? st[2] : null ] ); if( rdel ) ydel = true; return; }
			var ai = ACC_NAMES.map( function( x ) { return x + sfx; } ).indexOf( n );
			if( ai !== -1 ) { a[ai] = del ? '-' : ( v === '1' ? 'y' : ( v === '-1' ? 'n' : a[ai] ) ); names.push( ACC_NAMES[ai] ); if( del ) revoke[ai] = true; return; }
			var id = legacyId( n, gen );
			if( id !== null ) { if( !del && ( v === '1' || v === '-1' ) ) ids.push( [ id, v ] ); return; }
			var L = [ 'g', 'm', 'l' ].filter( function( k ) { return n === CM_NAMES[k] + sfx; } )[0];
			if( L && !del ) {
				var one = {};
				v.split( '|' ).forEach( function( pair ) { var q = pair.split( ':' ); if( CM_KEYS[L].indexOf( q[0] ) !== -1 ) one[ q[0] ] = q[1] === 'true'; } );
				if( Object.keys( one ).length ) cm[L] = one;
				if( L === 'g' ) extra = cmExtra( [ v ] );
				return;
			}
			var U = USA.filter( function( p ) { return p[1] === n; } )[0];
			if( U ) { usa.push( [ U[0], del ? null : v ] ); return; }
			if( n === 'map_refusal_mark' + sfx ) { rmark = del ? '' : ( /^(rp|r|p)$/.test( v ) ? v : undefined ); return; }
			if( n === 'MAP_GMTString' + sfx && !del && parseGmt( v ) !== null ) gmt = parseGmt( v );
			if( n === 'map_implicit_consent' + sfx && !del && parseIso( v ) !== null ) imark = parseIso( v );
			if( n === 'map_implicit_consent' + sfx && del ) idel = true;
			if( n === 'map_gpc_consent' + sfx ) { wset = del ? null : ( parseIso( v ) !== null ? parseIso( v ) : undefined ); return; }
			if( n === 'map_iab_optin' + sfx ) { bset = del ? null : optinOf( v ); return; }
			if( n === 'map_user_uuid' ) { uset = del ? null : ( USA_PAT.map_user_uuid.test( v ) ? uuidToU( v.toLowerCase() ) : undefined ); return; }
			if( n === 'map_iab_sf1_rev' ) { fset = del ? null : ( v === '1' && st.length > 2 && st[2] > 0 ? now + Math.round( st[2] * DAY ) : undefined ); return; }
			var TL = TECH.filter( function( p ) { return p[1] === n; } )[0];
			if( TL ) tset.push( [ TL[0], del ? null : ( TL[0] === 'z' ? geoOf( v ) : ( v === '1' ? '1' : undefined ) ) ] );
		} );
		var pend = traceOpen( c0, t0, ctx ), mk = mirrorKept( c0, cookies || {}, ctx );
		var acc0 = acceptedOf( cur ), mask = mk.length > 0 && [ 0, 1 ].every( function( i ) { return mk.indexOf( ACC_NAMES[i] + sfx ) !== -1 || ( acc0[i] !== null && acc0[i].v === '-1' ); } );
		var vv0 = ( mk.length > 0 && kind === 'plain' ) ? viewValues( facadeNames( facadeState( obj, cookies, ctx ), ctx ) ) : null;
		var holds0 = !!vv0 && optoutHolds( vv0 ), kept0 = holds0 ? optoutKept( vv0, ctx, vv0 ) : {};
		if( holds0 ) mask = true;
		if( ( pend || mk.length ) && kind === 'plain' )
		{
			ids = ids.filter( function( p ) { return p[1] === '-1'; } );
			Object.keys( cm ).forEach( function( L ) { Object.keys( cm[L] ).forEach( function( k ) { if( cm[L][k] ) { if( mask && CM_GOVERNED.indexOf( k ) !== -1 && !kept0[k] ) cm[L][k] = false; else delete cm[L][k]; } } ); if( !Object.keys( cm[L] ).length ) delete cm[L]; } );
			if( extra ) { extra = extra.filter( function( p ) { return p[1] === '0'; } ); if( !extra.length ) extra = null; }
			gmt = undefined;
			if( wset ) wset = undefined;
			if( bset ) bset = undefined;
		}
		var wholeG = false;
		if( kind === 'whole' && cm.g && a.join( '' ) === 'nn' && names.indexOf( ACC_NAMES[0] ) !== -1 && names.indexOf( ACC_NAMES[1] ) !== -1 )
		{
			var vr = viewValues( facadeNames( facadeState( obj, cookies || {}, ctx ), ctx ) ), inV = function( n ) { return vr[n] !== undefined && vr[n] !== null; };
			wholeG = !( ( inV( ACC_NAMES[0] + sfx ) || inV( ACC_NAMES[1] + sfx ) ) && inV( CM_NAMES.g + sfx ) );
		}
		var o;
		if( kind === 'whole' || kind === 'point' )
		{
			var g = { kind: kind, gen: ctx.gen };
			var av = a.join( '' );
			if( kind === 'whole' )
			{
				if( okA( av ) ) g.a = av;
				g.grant = ids.filter( function( p ) { return p[1] === '1'; } ).map( function( p ) { return p[0]; } );
				g.deny = ids.filter( function( p ) { return p[1] === '-1'; } ).map( function( p ) { return p[0]; } );
				if( has( w, 'unlisted' ) ) g.unlisted = w.unlisted;
				if( wholeG ) g.wholeG = true;
				if( w.renew === true ) g.renew = true;
			}
			else
			{
				if( names.length && okA( av ) ) { g.a = av; g.names = names; }
				g.ids = ids;
			}
			if( Object.keys( cm ).length ) g.cm = cm;
			if( rmark !== undefined ) g.r = rmark;
			o = applyGesture( c0, g, now, cookies );
		}
		else o = plainWrite( c0, ids, cm, pend, now, ctx );
		if( !o ) o = ( c0 && !c0.fail ) ? clone( c0 ) : null;
		if( !o && usa.some( function( u ) { return u[1] !== null; } ) ) o = { v: 1, sec: {}, blocks: [] };
		var q0 = ( c0 && !c0.fail && has( c0.sec, 'q' ) ) ? c0.sec.q : 0, q1 = ( o && !o.fail && has( o.sec, 'q' ) ) ? o.sec.q : 0, late = false;
		var blk = ( o && !o.fail ) ? findBlock( o, g36 ) : null;
		if( imark !== null && blk && has( blk, 'd' ) && blk.d === imark && blk.i !== imark ) { blk.i = imark; pdel( blk, 'X', 'i' ); late = true; }
		if( has( ctx, 'prevGen' ) && imp0 && blk && has( blk, 'd' ) && blk.d === d0 && !has( blk, 'i' ) && !has( blk, 'o' ) ) { blk.o = 1; late = true; }
		if( wholeG && blk )
		{
			if( JSON.stringify( extra || null ) !== JSON.stringify( blk.e || null ) ) { if( extra ) blk.e = extra; else delete blk.e; late = true; }
		}
		else if( extra && blk )
		{
			var ne = extraMerge( blk.e, extra, true );
			if( JSON.stringify( ne ) !== JSON.stringify( blk.e || null ) ) { if( ne ) blk.e = ne; else delete blk.e; late = true; }
		}
		if( gmt !== undefined && blk && blk.c !== gmt ) { blk.c = gmt; late = true; }
		if( kind === 'plain' && rmark !== undefined && blk ) { if( rmark && blk.r !== rmark ) { blk.r = rmark; pset( blk, 'X', 'r', addMonths( now, 6 ) ); late = true; } else if( !rmark && has( blk, 'r' ) ) { delete blk.r; pdel( blk, 'X', 'r' ); late = true; } }
		var needBlk = ( wset !== undefined && wset !== null ) || ( bset !== undefined && bset !== null );
		if( needBlk && o && !o.fail && !blk ) { o = clone( o ); o.blocks.push( { gen: g36 } ); blk = findBlock( o, g36 ); }
		if( needBlk && !o ) { o = { v: 1, sec: {}, blocks: [ { gen: g36 } ] }; blk = findBlock( o, g36 ); }
		if( blk && wset !== undefined )
		{
			if( wset === null ) { if( has( blk, 'w' ) ) { delete blk.w; pdel( blk, 'X', 'w' ); late = true; } }
			else if( blk.w !== wset ) { blk.w = wset; pset( blk, 'X', 'w', addMonths( now, 6 ) ); late = true; }
		}
		if( blk && bset !== undefined )
		{
			if( bset === null ) { if( blk.b ) { delete blk.b; pdel( blk, 'X', 'b' ); late = true; } }
			else if( canon( blk.b ) !== canon( bset ) || kind === 'point' ) { blk.b = bset; if( kind === 'whole' ) pdel( blk, 'X', 'b' ); else pset( blk, 'X', 'b', addMonths( now, 6 ) ); late = true; }
		}
		var revokeAll = ( revoke[0] && revoke[1] ) || ( ( apres[0] || apres[1] ) && ( !apres[0] || revoke[0] ) && ( !apres[1] || revoke[1] ) );
		if( blk && kind === 'plain' && revokeAll && has( blk, 'i' ) && has( blk, 'd' ) && blk.i === blk.d )
		{
			var hRev = blk.h;
			if( hRev !== undefined ) [ 'g', 'm', 'l', 'w', 'b', 'r' ].concat( ( blk.unk || [] ).map( function( p ) { return p[0]; } ) ).forEach( function( L ) { if( present( blk, L ) && pget( blk.X, L ) === undefined ) pset( blk, 'X', L, hRev ); } );
			[ 'a', 's', 'x', 'k', 'j', 'd', 'i', 'o' ].concat( has( blk, 'e' ) && !has( blk, 'g' ) ? [] : [ 'h' ] ).forEach( function( L ) { delete blk[L]; pdel( blk, 'X', L ); } );
			late = true;
		}
		if( blk && idel && has( blk, 'i' ) ) { delete blk.i; pdel( blk, 'X', 'i' ); late = true; }
		if( !o && ( ( uset !== undefined && uset !== null ) || ( fset !== undefined && fset !== null ) ) ) o = { v: 1, sec: {}, blocks: [] };
		if( o && !o.fail && uset !== undefined )
		{
			var req0 = [ 'O', 'P', 'L', 'M', 'F', 'G' ].some( function( L ) { return has( o.sec, L ); } );
			if( uset === null ) { if( has( o.sec, 'u' ) ) { delete o.sec.u; pdel( o.sec, 'X', 'u' ); late = true; } }
			else if( o.sec.u !== uset ) { o.sec.u = uset; pset( o.sec, 'X', 'u', req0 ? now + D400.ms : ( blk && has( blk, 'h' ) ? blk.h : addMonths( now, 6 ) ) ); late = true; }
		}
		if( o && !o.fail && fset !== undefined )
		{
			if( fset === null ) { if( has( o.sec, 'f' ) ) { delete o.sec.f; pdel( o.sec, 'X', 'f' ); late = true; } }
			else if( o.sec.f !== '1' || pget( o.sec.X, 'f' ) !== fset ) { o.sec.f = '1'; pset( o.sec, 'X', 'f', fset ); late = true; }
		}
		var lateB = late;
		if( o && !o.fail ) usa.forEach( function( u ) {
			if( u[1] === null ) { if( has( o.sec, u[0] ) ) { delete o.sec[ u[0] ]; pdel( o.sec, 'X', u[0] ); late = true; } return; }
			if( !USA_PAT[ USA.filter( function( p ) { return p[0] === u[0]; } )[0][1] ].test( u[1] ) ) return;
			var tf = {}; usaToField( tf, u[0], u[1], now );
			if( canon( o.sec[ u[0] ] ) === canon( tf[ u[0] ] ) && pget( o.sec.X, u[0] ) === pget( tf.X, u[0] ) ) return;
			o.sec[ u[0] ] = tf[ u[0] ]; pset( o.sec, 'X', u[0], pget( tf.X, u[0] ) ); late = true;
		} );
		if( ydel && o && !o.fail && has( o.sec, 'y' ) ) { delete o.sec.y; late = true; }
		if( lateB && q1 === q0 && kind === 'point' && !timedAt( o, blk, now ) ) blk.f = now;
		if( late ) { if( q1 === q0 ) bump( o ); o = normC( o, now ); }
		var wrote = ( q1 !== q0 ) || late;
		var plan = writePlan( { c: o, t: t0 }, cookies || {}, ctx, c0 );
		var t1 = t0 && !t0.fail ? clone( t0 ) : null;
		var others = function( t ) { return ( t && t.p ) ? t.p.filter( function( tr ) { return tr.gen !== g36; } ) : []; };
		var own1 = t1 ? ownTrace( t1, g36 ) : null;
		if( own1 && !pend && !( has( own1, 't' ) && now < own1.t + TRACE_KEEP ) ) { t1.p = others( t1 ); if( !t1.p.length ) delete t1.p; t1 = Object.keys( t1 ).length > 1 ? normT( t1, now ) : null; }
		if( wrote && kind !== 'plain' && !( pend && kind !== 'whole' ) && plan.c && !plan.c.fail && findBlock( plan.c, g36 ) )
		{
			t1 = t1 || { v: 1 };
			var tr = { gen: g36, q: plan.c.sec.q };
			if( stamped( plan.c, now, ctx ) ) tr.t = now;
			tr.x = addMonths( now, 6 );
			t1.p = others( t1 ).concat( [ tr ] );
			t1 = normT( t1, now );
		}
		else if( wrote && pend && kind === 'point' ) { ownTrace( t1, g36 ).x = addMonths( now, 6 ); t1 = normT( t1, now ); }
		if( tset.some( function( p ) { return p[1] !== undefined; } ) )
		{
			var t2 = t1 ? clone( t1 ) : { v: 1 }, tch = false;
			tset.forEach( function( p ) {
				if( p[1] === undefined ) return;
				if( p[1] === null ) { if( has( t2, p[0] ) ) { delete t2[ p[0] ]; pdel( t2, 'X', p[0] ); tch = true; } return; }
				var tx = now + ( p[0] === 'n' ? 12 * HOUR : 7 * DAY );
				if( canon( t2[ p[0] ] ) === canon( p[1] ) && pget( t2.X, p[0] ) === tx ) return;
				t2[ p[0] ] = p[1]; pset( t2, 'X', p[0], tx ); tch = true;
			} );
			if( tch ) { t1 = normT( t2, now ); if( Object.keys( t1 ).length <= 1 ) t1 = null; }
		}
		pass.forEach( function( p ) {
			if( p[1] !== null ) { plan.set[ p[0] ] = { v: p[1], exp: p[2] === null ? null : now + p[2] * DAY }; return; }
			delete plan.set[ p[0] ];
			if( vals( cookies || {}, p[0] ).length && plan.del.indexOf( p[0] ) === -1 ) { plan.del.push( p[0] ); plan.del.sort( cmpStr ); }
		} );
		var res = { c: plan.c, t: t1, set: plan.set, del: plan.del, imported: plan.imported };
		if( pv.imported.length ) res.imported = pv.imported.concat( plan.imported.filter( function( n ) { return pv.imported.indexOf( n ) === -1; } ) ).sort( cmpStr );
		if( pv.adopted !== null ) res.adopted = pv.adopted;
		return res;
	}

	function timedAt( o, blk, now ) {
		var seen = [], x6 = addMonths( now, 6 );
		[ 'd', 'h' ].forEach( function( L ) { if( has( blk, L ) ) seen.push( blk[L] ); } );
		[ blk.X, blk.Y, o.sec.X ].forEach( function( list ) { ( list || [] ).forEach( function( p ) { seen.push( p[1] ); } ); } );
		return seen.some( function( x ) { return x === now || x === x6 || x === now + D400.ms; } );
	}

	function plainWrite( c0, ids, cm, pend, now, ctx ) {
		var o = ( c0 && !c0.fail ) ? clone( c0 ) : { v: 1, sec: {}, blocks: [] }, g36 = genOf( ctx ), changed = false, renewed = false;
		var blk = findBlock( o, g36 ), fresh = !blk;
		if( fresh ) blk = { gen: g36 };
		var x6 = addMonths( now, 6 );
		ids.forEach( function( iv ) {
			var p = idList( String( iv[0] ), iv[1] === '1' );
			if( !p || ( blk[p.L] && blk[p.L].indexOf( p.v ) !== -1 ) ) return;
			removeId( blk, p.other, p.v );
			addId( blk, p.L, p.v );
			pset( blk, 'Y', String( p.v ), x6 );
			changed = true;
		} );
		Object.keys( cm ).forEach( function( L ) {
			var v = blk[L];
			Object.keys( cm[L] ).forEach( function( k ) { v = cmSet( v, L, k, cm[L][k] ); } );
			if( v && v !== blk[L] ) { blk[L] = v; pset( blk, 'X', L, x6 ); v.split( '' ).forEach( function( ch, i ) { if( ch === '0' ) pdel( blk, 'Y', cmTok( L, i ) ); } ); changed = true; return; }
			var loose = v && v.split( '' ).some( function( ch, i ) { return ch !== '-' && pget( blk.Y, cmTok( L, i ) ) === undefined; } ), ex = effX( blk, L );
			if( L === 'g' && !pend && loose && ( ex === undefined || ex < x6 ) ) { pset( blk, 'X', L, x6 ); renewed = true; }
		} );
		if( !changed && !renewed ) return c0 ? clone( c0 ) : null;
		delete blk.raw;
		if( blk.Y ) blk.Y.sort( function( x, y ) { return cmpStr( x[0], y[0] ); } );
		if( fresh ) o.blocks.push( blk );
		var y0 = o.sec.y;
		bump( o );
		if( !changed && y0 !== undefined ) o.sec.y = y0;
		return normC( o, now );
	}

	function lifeC( c, now ) {
		var x = [], cap = now + D400.ms;
		( c.sec.X || [] ).forEach( function( p ) { x.push( p[1] ); } );
		c.blocks.forEach( function( b ) {
			[ 'h', 'c' ].forEach( function( L ) { if( has( b, L ) ) x.push( b[L] ); } );
			[ b.X, b.Y ].forEach( function( l ) { ( l || [] ).forEach( function( p ) { x.push( p[1] ); } ); } );
		} );
		return x.length ? Math.min( Math.max.apply( null, x ), cap ) : cap;
	}

	function lifeT( t, now ) {
		var x = [], cap = now + D400.ms;
		( t.X || [] ).forEach( function( p ) { x.push( p[1] ); } );
		( t.p || [] ).forEach( function( tr ) { if( typeof tr.x === 'number' ) x.push( tr.x ); } );
		return x.length ? Math.min( cap, Math.max.apply( null, x ) ) : cap;
	}

	var A_RANK = { 'n': 2, '-': 1, 'y': 0 };
	var CM_RANK = { '0': 2, '-': 1, '1': 0 };

	function rankMerge( a, b, rank, len ) {
		var out = '';
		for( var i = 0; i < len; i++ )
		{
			var x = a.charAt( i ) || '-', y = b.charAt( i ) || '-';
			out += rank[x] >= rank[y] ? x : y;
		}
		return out.replace( /-+$/, '' );
	}

	function effX( o, L ) { var x = pget( o.X, L ); return x !== undefined ? x : o.h; }

	function markRevoked( A, B, wb ) {
		if( !has( A, 'r' ) || wb === null || wb === undefined ) return A.r;
		var e = effX( A, 'r' );
		if( e === undefined || !( e < addMonths( wb * 1000, 6 ) ) ) return A.r;
		return A.r.split( '' ).filter( function( ch ) { return ( ( B && B.r ) || '' ).indexOf( ch ) !== -1; } ).join( '' );
	}

	function tieMerge( A, B, wa, wb ) {
		var o = { gen: A.gen };
		var hs = [ A.h, B.h ].filter( function( h ) { return h !== undefined; } );
		if( hs.length ) o.h = Math.min.apply( null, hs );
		if( has( A, 'd' ) ) o.d = A.d;
		var setExp = function( L, e ) { if( e !== undefined && e !== o.h ) pset( o, 'X', L, e ); };
		var pickExp = function( L, deny ) {
			var e = [ A, B ].filter( function( z ) { return has( z, L ); } ).map( function( z ) { return effX( z, L ); } ).filter( function( v ) { return v !== undefined; } );
			if( e.length ) setExp( L, deny ? Math.max.apply( null, e ) : Math.min.apply( null, e ) );
		};
		if( A.a || B.a )
		{
			var a = rankMerge( A.a || '--', B.a || '--', A_RANK, 2 );
			a = ( a + '--' ).slice( 0, 2 );
			if( a !== '--' ) { o.a = a; pickExp( 'a', a.charAt( 0 ) === 'n' || a.indexOf( 'y' ) === -1 ); }
		}
		[ 'g', 'm', 'l' ].forEach( function( L ) {
			if( !has( A, L ) && !has( B, L ) ) return;
			var v = rankMerge( A[L] || '', B[L] || '', CM_RANK, CM_KEYS[L].length );
			if( v === '' ) return;
			o[L] = v;
			for( var i = 0; i < v.length; i++ )
			{
				if( v.charAt( i ) === '-' ) continue;
				var es = [ A, B ].filter( function( z ) { return ( z[L] || '' ).charAt( i ) === v.charAt( i ); } ).map( function( z ) {
					var y = pget( z.Y, cmTok( L, i ) ); return y !== undefined ? y : effX( z, L );
				} ).filter( function( e ) { return e !== undefined; } );
				if( !es.length ) continue;
				var e = v.charAt( i ) === '0' ? Math.max.apply( null, es ) : Math.min.apply( null, es );
				if( e !== o.h ) pset( o, 'Y', cmTok( L, i ), e );
			}
		} );
		var ints = Object.create( null ), raws = Object.create( null );
		[ [ 's', ints, '1' ], [ 'x', ints, '-1' ], [ 'k', raws, '1' ], [ 'j', raws, '-1' ] ].forEach( function( p ) {
			[ A, B ].forEach( function( z ) {
				( z[ p[0] ] || [] ).forEach( function( id ) {
					var key = String( id ), e = pget( z.Y, key ); if( e === undefined ) e = z.h;
					var cur = p[1][key];
					if( !cur || ( cur.v === '1' && p[2] === '-1' ) ) p[1][key] = { id: id, v: p[2], e: e };
					else if( cur.v === p[2] && e !== undefined ) cur.e = ( cur.e === undefined ) ? e : ( p[2] === '-1' ? Math.max( cur.e, e ) : Math.min( cur.e, e ) );
				} );
			} );
		} );
		[ [ ints, 's', 'x' ], [ raws, 'k', 'j' ] ].forEach( function( p ) {
			Object.keys( p[0] ).forEach( function( key ) {
				var it = p[0][key], L = it.v === '1' ? p[1] : p[2];
				( o[L] = o[L] || [] ).push( it.id );
				if( it.e !== undefined && it.e !== o.h ) pset( o, 'Y', key, it.e );
			} );
		} );
		if( o.s ) o.s.sort( function( a, b ) { return a - b; } );
		if( o.x ) o.x.sort( function( a, b ) { return a - b; } );
		if( o.k ) o.k = uniqSorted( o.k );
		if( o.j ) o.j = uniqSorted( o.j );
		if( o.Y ) o.Y.sort( function( a, b ) { return cmpStr( a[0], b[0] ); } );
		[ 'i', 'b' ].forEach( function( L ) {
			var src = has( A, L ) ? A : ( has( B, L ) ? B : null );
			if( src ) { o[L] = clone( src[L] ); pickExp( L, true ); }
		} );
		if( has( A, 'w' ) && has( B, 'w' ) && A.w === B.w ) { o.w = A.w; pickExp( 'w', false ); }
		var ra = markRevoked( A, B, wb ), rb = markRevoked( B, A, wa );
		if( ra || rb )
		{
			var r = ( ra || '' ) + ( rb || '' );
			o.r = ( r.indexOf( 'r' ) !== -1 ? 'r' : '' ) + ( r.indexOf( 'p' ) !== -1 ? 'p' : '' );
			var er = [ [ A, ra ], [ B, rb ] ].filter( function( p ) { return !!p[1]; } ).map( function( p ) { return effX( p[0], 'r' ); } ).filter( function( v ) { return v !== undefined; } );
			if( er.length ) setExp( 'r', Math.max.apply( null, er ) );
		}
		var cs = [ A.c, B.c ].filter( function( v ) { return v !== undefined; } );
		if( cs.length ) o.c = Math.min.apply( null, cs );
		var fs = [ A.f, B.f ].filter( function( v ) { return v !== undefined; } );
		if( fs.length ) o.f = Math.max.apply( null, fs );
		var vs = [ A.v, B.v ].filter( function( v ) { return v !== undefined; } );
		if( vs.length ) o.v = Math.max.apply( null, vs );
		if( has( A, 'o' ) || has( B, 'o' ) ) o.o = 1;
		if( has( A, 'e' ) || has( B, 'e' ) ) o.e = extraMerge( A.e, B.e, false );
		mergeUnk( o, A, B );
		tidyX( o, BLK_ORDER );
		return o;
	}

	function mergeUnk( o, A, B ) {
		var unk = clone( A.unk || [] );
		( B.unk || [] ).forEach( function( p ) { if( pget( unk, p[0] ) === undefined ) unk.push( clone( p ) ); } );
		if( !unk.length ) return;
		o.unk = unk;
		unk.forEach( function( p ) {
			var src = pget( A.unk, p[0] ) !== undefined ? A : B, x = pget( src.X, p[0] );
			if( x !== undefined ) pset( o, 'X', p[0], x );
		} );
	}

	function mergeBlocks( A, B, wa, wb ) {
		if( has( A, 'raw' ) && A.raw === B.raw ) return clone( A );
		var da = has( A, 'd' ) ? A.d : -1, db = has( B, 'd' ) ? B.d : -1;
		if( da > db ) return clone( A );
		if( db > da ) return clone( B );
		return tieMerge( A, B, wa, wb );
	}

	function mergeSec( A, B ) {
		var o = {};
		var take = function( L, v, xs, deny ) {
			o[L] = v;
			var e = xs.filter( function( x ) { return x !== undefined; } );
			if( e.length ) pset( o, 'X', L, deny ? Math.max.apply( null, e ) : Math.min.apply( null, e ) );
		};
		var both = function( L ) { return [ A, B ].filter( function( z ) { return has( z, L ); } ); };
		if( has( A, 'u' ) ) take( 'u', A.u, [ pget( A.X, 'u' ) ], false );
		else if( has( B, 'u' ) ) take( 'u', B.u, [ pget( B.X, 'u' ) ], false );
		var src = both( 'O' );
		if( src.length )
		{
			var best = src[0].O;
			src.forEach( function( z ) { if( z.O[0] > best[0] || ( z.O[0] === best[0] && z.O[1] > best[1] ) ) best = z.O; } );
			take( 'O', best.slice(), src.map( function( z ) { return pget( z.X, 'O' ); } ), true );
		}
		[ 'P', 'L', 'M', 'F', 'G', 'A', 'y', 'q' ].forEach( function( L ) {
			var s = both( L );
			if( !s.length ) return;
			var v = Math.max.apply( null, s.map( function( z ) { return z[L]; } ) );
			if( L === 'y' || L === 'q' ) { o[L] = v; return; }
			take( L, v, s.map( function( z ) { return pget( z.X, L ); } ), [ 'L', 'F', 'A' ].indexOf( L ) !== -1 );
		} );
		var bestO = has( o, 'O' ) ? o.O[0] : null;
		var es = both( 'E' ).filter( function( z ) { return bestO === null || ( has( z, 'O' ) && z.O[0] === bestO ); } );
		if( es.length )
		{
			var common = es[0].E.filter( function( t ) { return es.every( function( z ) { return z.E.indexOf( t ) !== -1; } ); } );
			common = common.filter( function( t, i ) { return common.indexOf( t ) === i; } );
			if( common.length ) take( 'E', common, es.map( function( z ) { return pget( z.X, 'E' ); } ), false );
		}
		var rs = both( 'R' );
		if( rs.length )
		{
			var rb = rs[0].R;
			rs.forEach( function( z ) { if( z.R.t > rb.t || ( z.R.t === rb.t && z.R.r && !rb.r ) ) rb = z.R; } );
			take( 'R', clone( rb ), rs.map( function( z ) { return pget( z.X, 'R' ); } ), true );
		}
		var fs = both( 'f' );
		if( fs.length ) take( 'f', '1', fs.map( function( z ) { return pget( z.X, 'f' ); } ), false );
		if( has( A, 'D' ) ) o.D = A.D; else if( has( B, 'D' ) ) o.D = B.D;
		mergeUnk( o, A, B );
		tidyX( o, SEC_ORDER );
		return o;
	}

	function mergeCopies( a, b, now, ctx ) {
		if( !a ) return b ? clone( b ) : null;
		if( !b ) return clone( a );
		if( a.fail ) return clone( a );
		if( b.fail ) return clone( b );
		var oa = oldCopy( a, ctx ), ob = oldCopy( b, ctx ), g36 = ( ctx && has( ctx, 'gen' ) ) ? genOf( ctx ) : null;
		var mine = function( B ) { return g36 === null || B.gen === g36; };
		var deny = function( B ) { return mine( B ) ? denialsOnly( B ) : B; };
		if( oa ) { a = clone( a ); a.blocks = a.blocks.map( deny ); }
		if( ob ) { b = clone( b ); b.blocks = b.blocks.map( deny ); }
		if( oa && !ob ) { var z = a; a = b; b = z; }
		var wOf = function( x ) { return ( x.sec && has( x.sec, 'P' ) ) ? x.sec.P : null; };
		if( oa !== ob ) b.blocks = b.blocks.map( function( B ) {
			if( !mine( B ) || !has( B, 'r' ) ) return B;
			var F = null, r, N;
			a.blocks.forEach( function( x ) { if( x.gen === B.gen ) F = x; } );
			r = markRevoked( B, F, wOf( a ) );
			if( r === B.r ) return B;
			N = clone( B );
			if( r ) N.r = r; else { delete N.r; pdel( N, 'X', 'r' ); }
			return N;
		} );
		var o = { v: 1, sec: mergeSec( a.sec || {}, b.sec || {} ), blocks: [] };
		if( oa !== ob )
		{
			o.blocks = a.blocks.map( clone );
			b.blocks.forEach( function( B ) { if( mine( B ) ) importDenials( o, B, now ); } );
			return normC( o, now );
		}
		var keyOf = function( x ) { return x.gen; };
		a.blocks.forEach( function( A ) {
			var B = null;
			b.blocks.forEach( function( z ) { if( keyOf( z ) === keyOf( A ) ) B = z; } );
			o.blocks.push( B ? mergeBlocks( A, B, wOf( a ), wOf( b ) ) : clone( A ) );
		} );
		b.blocks.forEach( function( B ) {
			if( !a.blocks.some( function( z ) { return keyOf( z ) === keyOf( B ); } ) ) o.blocks.push( clone( B ) );
		} );
		return normC( o, now );
	}

	function mergeT( a, b, now ) {
		if( !a ) return b ? clone( b ) : null;
		if( !b ) return clone( a );
		if( a.fail ) return clone( a );
		if( b.fail ) return clone( b );
		var o = { v: 1 };
		var take = function( z, L ) { o[L] = clone( z[L] ); var x = pget( z.X, L ); if( x !== undefined ) pset( o, 'X', L, x ); };
		var exp = function( z, L ) { var x = pget( z.X, L ); return x === undefined ? -1 : x; };
		[ 'z', 't', 'e', 'n' ].forEach( function( L ) {
			if( !has( a, L ) ) { if( has( b, L ) ) take( b, L ); return; }
			take( has( b, L ) && exp( b, L ) > exp( a, L ) ? b : a, L );
		} );
		var tr = {};
		var later = function( y, x ) { return ( has( y, 't' ) && has( x, 't' ) ) ? y.t > x.t : ( y.x || 0 ) > ( x.x || 0 ); };
		( a.p || [] ).forEach( function( x ) { tr[ 'g' + x.gen ] = x; } );
		( b.p || [] ).forEach( function( y ) { var x = tr[ 'g' + y.gen ]; if( !x || later( y, x ) ) tr[ 'g' + y.gen ] = y; } );
		if( a.p || b.p ) o.p = Object.keys( tr ).map( function( k ) { return clone( tr[k] ); } );
		mergeUnk( o, a, b );
		tidyX( o, T_ORDER );
		return normT( o, now );
	}

	function idList( id, granted ) {
		if( RE_INT_ID.test( id ) ) return { L: granted ? 's' : 'x', other: granted ? 'x' : 's', v: parseInt( id, 10 ) };
		if( RE_RAW_ID.test( id ) && !isCmTok( id ) ) return { L: granted ? 'k' : 'j', other: granted ? 'j' : 'k', v: id };
		return null;
	}

	function removeId( blk, L, v ) {
		if( !blk[L] ) return;
		blk[L] = blk[L].filter( function( x ) { return x !== v; } );
		if( !blk[L].length ) delete blk[L];
	}

	function addId( blk, L, v ) {
		blk[L] = ( blk[L] || [] ).concat( [ v ] );
		if( L === 's' || L === 'x' ) blk[L].sort( function( a, b ) { return a - b; } ); else blk[L] = uniqSorted( blk[L] );
	}

	function cmSet( cur, L, key, value ) {
		var idx = CM_KEYS[L].indexOf( key );
		if( idx === -1 ) return cur;
		var s = ( cur || '' );
		while( s.length < CM_KEYS[L].length ) s += '-';
		s = s.slice( 0, idx ) + ( value ? '1' : '0' ) + s.slice( idx + 1 );
		return s.replace( /-+$/, '' );
	}

	function okA( a ) { return isStr( a ) && /^[yn-]{2}$/.test( a ) && a !== '--'; }

	function dropMarks( blk ) { [ 'i', 'w' ].forEach( function( L ) { delete blk[L]; pdel( blk, 'X', L ); } ); }

	var MAX_Q = 101559956668415;
	function bump( o ) { o.sec.q = Math.min( ( has( o.sec, 'q' ) ? o.sec.q : 0 ) + 1, MAX_Q ); delete o.sec.y; }

	function applyGesture( obj, g, now, cookies ) {
		var o = ( obj && !obj.fail ) ? clone( obj ) : { v: 1, sec: ( obj && obj.fail && cookies ) ? usaSection( cookies, now ) : {}, blocks: [] };
		if( g.kind === 'exception' ) return grantException( obj, o, g, now );
		var gen36 = genOf( g );
		var blk = findBlock( o, gen36 );
		if( !blk ) { blk = { gen: gen36 }; o.blocks.push( blk ); }
		if( g.kind === 'whole' )
		{
			var named = [].concat( g.grant || [], g.deny || [] ).map( function( id ) { var p = idList( String( id ), true ); return p ? String( p.v ) : null; } );
			var unlisted = has( g, 'unlisted' ) ? g.unlisted === true : g.a === 'nn';
			var denyAll = unlisted ? [].concat( blk.s || [], blk.x || [], blk.k || [], blk.j || [] ).map( String ) : [];
			named = named.concat( denyAll );
			[ 's', 'x', 'k', 'j' ].forEach( function( L ) {
				( blk[L] || [] ).forEach( function( id ) { var key = String( id ); if( named.indexOf( key ) === -1 && pget( blk.Y, key ) === undefined && has( blk, 'h' ) ) pset( blk, 'Y', key, blk.h ); } );
				if( blk[L] ) { blk[L] = blk[L].filter( function( id ) { return named.indexOf( String( id ) ) === -1; } ); if( !blk[L].length ) delete blk[L]; }
			} );
			named.forEach( function( key ) { if( key !== null ) pdel( blk, 'Y', key ); } );
			var hOld = blk.h;
			blk.d = now;
			blk.h = addMonths( now, 6 );
			delete blk.o;
			if( okA( g.a ) ) blk.a = g.a;
			pdel( blk, 'X', 'a' );
			[ 'i', 'w' ].forEach( function( L ) { delete blk[L]; pdel( blk, 'X', L ); } );
			( g.grant || [] ).forEach( function( id ) { var p = idList( String( id ), true ); if( p ) addId( blk, p.L, p.v ); } );
			[].concat( g.deny || [], denyAll ).forEach( function( id ) {
				var p = idList( String( id ), false );
				if( p ) { removeId( blk, p.other, p.v ); if( !( blk[p.L] && blk[p.L].indexOf( p.v ) !== -1 ) ) addId( blk, p.L, p.v ); }
			} );
			[ 'g', 'm', 'l' ].forEach( function( L ) {
				if( !g.cm || !g.cm[L] ) { if( has( blk, L ) && pget( blk.X, L ) === undefined && hOld !== undefined ) pset( blk, 'X', L, hOld ); return; }
				var v = ( L === 'g' && g.wholeG === true ) ? null : blk[L], v0 = blk[L], x0 = pget( blk.X, L );
				Object.keys( g.cm[L] ).forEach( function( k ) {
					var i = CM_KEYS[L].indexOf( k ), val = g.cm[L][k];
					if( g.renew === true && val === true && i !== -1 && CM_GOVERNED.indexOf( k ) !== -1 )
					{
						var y0 = pget( blk.Y, cmTok( L, i ) ), e0 = y0 !== undefined ? y0 : ( x0 !== undefined ? x0 : hOld );
						if( isStr( v0 ) && v0.charAt( i ) === '1' && e0 !== undefined && e0 > now ) { v = cmSet( v, L, k, true ); pset( blk, 'Y', cmTok( L, i ), e0 ); return; }
						val = false;
					}
					v = cmSet( v, L, k, val );
					if( i !== -1 ) pdel( blk, 'Y', cmTok( L, i ) );
				} );
				if( v ) blk[L] = v;
				pdel( blk, 'X', L );
			} );
			if( has( g, 'r' ) && ( g.r === '' || /^(rp|r|p)$/.test( g.r ) ) ) { if( g.r ) blk.r = g.r; else delete blk.r; pdel( blk, 'X', 'r' ); }
			if( blk.b ) pdel( blk, 'X', 'b' );
			if( isStr( g.u ) && parseU( g.u ) !== null && !has( o.sec, 'u' ) ) o.sec.u = g.u;
			if( has( o.sec, 'u' ) )
			{
				var req = [ 'O', 'P', 'L', 'M', 'F', 'G' ].some( function( L ) { return has( o.sec, L ); } );
				pset( o.sec, 'X', 'u', req ? now + D400.ms : blk.h );
			}
			bump( o );
			return normC( o, now );
		}
		var changed = false;
		var list = Array.isArray( g.ids ) ? g.ids : ( has( g, 'id' ) ? [ [ g.id, g.value ] ] : [] );
		list.forEach( function( iv ) {
			var p = idList( String( iv[0] ), iv[1] === '1' );
			if( p && !( blk[p.L] && blk[p.L].indexOf( p.v ) !== -1 ) )
			{
				removeId( blk, p.other, p.v );
				addId( blk, p.L, p.v );
				pset( blk, 'Y', String( p.v ), addMonths( now, 6 ) );
				changed = true;
			}
		} );
		var writesAll = Array.isArray( g.names ) ? g.names.indexOf( ACC_NAMES[0] ) !== -1 : true;
		if( has( g, 'a' ) && okA( g.a ) && g.a.charAt( 0 ) === 'n' && writesAll )
		{
			var x6 = addMonths( now, 6 );
			if( blk.a !== g.a || pget( blk.X, 'a' ) !== x6 ) { blk.a = g.a; pset( blk, 'X', 'a', x6 ); changed = true; }
		}
		else if( has( g, 'a' ) && okA( g.a ) && g.a.charAt( 0 ) === 'y' )
		{
			if( blk.a !== g.a || pget( blk.X, 'a' ) !== undefined ) { blk.a = g.a; pdel( blk, 'X', 'a' ); changed = true; }
		}
		else if( has( g, 'a' ) && okA( g.a ) && blk.a !== g.a )
		{
			blk.a = g.a;
			if( !has( blk, 'h' ) ) pset( blk, 'X', 'a', addMonths( now, 6 ) );
			changed = true;
		}
		else if( has( g, 'a' ) && okA( g.a ) && g.a.charAt( 0 ) === '-' && !has( blk, 'h' ) && ( !Array.isArray( g.names ) || g.names.indexOf( ACC_NAMES[1] ) !== -1 ) &&
			pget( blk.X, 'a' ) !== undefined && pget( blk.X, 'a' ) < addMonths( now, 6 ) )
		{
			pset( blk, 'X', 'a', addMonths( now, 6 ) );
			changed = true;
		}
		if( g.cm )
		{
			[ 'g', 'm', 'l' ].forEach( function( L ) {
				if( !g.cm[L] ) return;
				var v = blk[L];
				Object.keys( g.cm[L] ).forEach( function( k ) { v = cmSet( v, L, k, g.cm[L][k] ); } );
				if( v )
				{
					var x6 = addMonths( now, 6 );
					if( v !== blk[L] ) { blk[L] = v; changed = true; }
					for( var i = 0; i < v.length; i++ ) if( v.charAt( i ) !== '-' && pget( blk.Y, cmTok( L, i ) ) !== x6 ) { pset( blk, 'Y', cmTok( L, i ), x6 ); changed = true; }
				}
			} );
		}
		if( has( g, 'r' ) && ( g.r === '' || /^(rp|r|p)$/.test( g.r ) ) && ( blk.r || '' ) !== g.r )
		{
			if( g.r ) { blk.r = g.r; pset( blk, 'X', 'r', addMonths( now, 6 ) ); } else { delete blk.r; pdel( blk, 'X', 'r' ); }
			changed = true;
		}
		if( !changed ) return obj ? clone( obj ) : null;
		if( blk.b ) pset( blk, 'X', 'b', addMonths( now, 6 ) );
		if( g.kind === 'point' )
		{
			var seenG = [], x6g = addMonths( now, 6 );
			[ 'd', 'h' ].forEach( function( L ) { if( has( blk, L ) ) seenG.push( blk[L] ); } );
			[ blk.X, blk.Y, o.sec.X ].forEach( function( list ) { ( list || [] ).forEach( function( p ) { seenG.push( p[1] ); } ); } );
			if( !seenG.some( function( x ) { return x === now || x === x6g || x === now + D400.ms; } ) ) blk.f = now;
		}
		if( blk.Y ) blk.Y.sort( function( a, b ) { return cmpStr( a[0], b[0] ); } );
		dropMarks( blk );
		bump( o );
		return normC( o, now );
	}

	function grantException( obj, o, g, now ) {
		var unchanged = obj ? clone( obj ) : null;
		if( !RE_TOKEN.test( g.token ) ) return unchanged;
		var e = ( o.sec.E || [] ).slice();
		if( e.indexOf( g.token ) !== -1 ) return unchanged;
		e.push( g.token );
		if( e.length > 50 || e.join( '-' ).length > E_MAX ) return unchanged;
		o.sec.E = e;
		pset( o.sec, 'X', 'E', now + D400.ms );
		var own = has( g, 'gen' ) ? findBlock( o, genOf( g ) ) : null;
		if( own ) dropMarks( own );
		bump( o );
		o = normC( o, now );
		return encodeC( o ).length <= CAP_C ? o : unchanged;
	}

	var codec = {
		id: 'c466d7aeae343a2e',
		DAY: DAY,
		CAP_C: CAP_C,
		CAP_T: CAP_T,
		encodeC: encodeC,
		decodeC: decodeC,
		encodeT: encodeT,
		decodeT: decodeT,
		todayNames: todayNames,
		mirror: mirror,
		mergeCopies: mergeCopies,
		applyGesture: applyGesture,
		mergeT: mergeT,
		zoneImplicit: zoneImplicit,
		fitCap: fitCap,
		fitCapT: fitCapT,
		normGen: normGen,
		usaSection: usaSection,
		importForeign: importForeign,
		marksValid: marksValid,
		legacyDeletes: legacyDeletes,
		writePlan: writePlan,
		addMonths: addMonths,
		canon: canon,
		uuidToU: uuidToU,
		uToUuid: uToUuid,
		isoOf: isoOf,
		gmtOf: gmtOf,
		pageMode: pageMode,
		facadeView: facadeView,
		facadeRead: facadeRead,
		facadeExists: facadeExists,
		facadeWrite: facadeWrite,
		facadePending: facadePending,
		traceOpen: traceOpen,
		exportSave: exportSave,
		refusalSignalsSave: refusalSignalsSave,
		pruneExceptionsSave: pruneExceptionsSave,
		optoutForeignGrant: optoutForeignGrant,
		reconcileSave: reconcileSave,
		refusalRenewDue: refusalRenewDue,
		prevImport: prevImport,
		cachedView: cachedView,
		fixedGenOf: fixedGenOf,
		ctxFromConfig: ctxFromConfig,
		lifeC: lifeC,
		lifeT: lifeT,
		parseC: parseC,
		parseT: parseT,
		normC: normC,
		normBlock: normBlock,
		normCm: normCm,
		normT: normT,
		normTraces: normTraces,
		tieMerge: tieMerge,
		markRevoked: markRevoked,
		importBare: importBare,
		mirrorAll: mirrorAll,
		mirrorKept: mirrorKept,
		mirrorOnly: mirrorOnly,
		grantException: grantException,
		plainWrite: plainWrite,
		facadeState: facadeState,
		ownTrace: ownTrace,
		serverChoice: serverChoice,
		pendingBlock: pendingBlock,
		optoutHolds: optoutHolds,
		optoutKept: optoutKept,
		googleTokened: googleTokened,
		optoutKeyGranted: optoutKeyGranted
	};

	if( root ) root.MAP_ConsentCodec = codec;
} )( typeof window !== 'undefined' ? window : null );
/* MAP_CONSENT_CODEC_END */

// the consent codec of this script, taken once
var map_consent_codec = ( typeof window !== 'undefined' && window.MAP_ConsentCodec ) ? window.MAP_ConsentCodec : null;

var MAP_SYS = {
	'plugin_version' 					: null,
	'parse_config_version_number' 		: null,
	'js_internal_version' 				: "3.0084",
	'cookie_shield_version' 			: null,
	'js_technology' 					: "plain",
	'maplog' 							: "\x1b[40m\x1b[97m[MyAgilePrivacy]\x1b[0m ",
	'map_initted' 						: false,
	'map_banner_ready_waiting' 			: false,
	'map_banner_ready_done' 			: false,
	'map_after_init_done' 				: false,
	'map_document_load' 				: false,
	'map_debug' 						: false,
	'map_cookie_expire' 				: 180,
	'ccpa_cookie_expire' 				: 400,
	'ccpa_renew_expire' 				: 3,
	'map_skip_regexp' 					: [/.*oxygen_iframe=true.*$/, /.*ct_builder=true.*$/],
	'map_missing_cookie_shield' 		: null,
	'map_detectableKeys' 				: null,
	'map_detectedKeys' 					: null,
	'map_notify_title'					: false,
	'map_first_layer_branded'			: false,
	'enforce_youtube_privacy_v2'		: false,
	'in_iab_context' 					: false,
	'dependencies' 						: [],
	'microsoft_cmode' 					: null,
	'clarity_cmode' 					: null,
	'clarity_cmp_id' 					: "150",
	'cmode_v2' 							: null,
	'cmode_v2_implementation_type' 		: null,
	'cmode_v2_forced_off_ga4_advanced' 	: null,
	'cmode_v2_js_on_error'				: null,
	'starting_gconsent' 				: [],
	'current_gconsent'					: [],
	'starting_mconsent' 				: [],
	'current_mconsent'					: [],
	'starting_cconsent' 				: [],
	'current_cconsent'					: [],
	'map_accept_all_button'				: null,
	'map_reject_all_button'				: null,
	'user_uuid'							: null,
	'last_consent_modify_date'			: null,
	'some_positive_consent_given'		: false,
	'early_gcmode'						: false,
	'reset_postfix_applied'				: false,
	'frontend_regulation'				: null,
	'geo_enabled'						: false,
	'geo_sede_strong'					: false,
	'geo_force_optout'					: {},
	'geo_resolved'						: false,  // true once country+native are known
	'geo_country'						: null,    // ISO alpha-2 lowercase
	'geo_native'						: null,    // 'block' | 'noblock'
	'geo_eff_type'						: 'block', // effective regime after effType logic
	'geo_bar_deferred'					: false,   // true while toggleBar is waiting for geo resolution
	'signal_held'						: false,
	'signal_hold_seen'					: false,
	'send_ga4_event_on_consent_change'	: null,
	'allow_js_fast_callback'			: null,
	'cookie_domain'						: null,
	'allow_iab_disclosure_url'			: true,
	'iab_early_init_done'				: false,
	'iab_full_init_done'				: false,
	'iab_full_init_promise'				: null,
	'iab_lang'							: null,
	'iab_pending_consent'				: null,
	'iab_pending_skip_sf'				: null,
	'iab_accept_all_skip_sf'			: [],
};

// bof MapLogger
(function (global) {
    // Define only if not already defined
    if (typeof global.MapLogger !== 'undefined' && global.MapLogger) {
        return;
    }

    function noop() {}

    function makeNoopLogger() {
        return {
            log: noop,
            info: noop,
            warn: noop,
            error: noop,
            debug: noop,
            group: noop,
            trace: noop,
            clear: noop,
            dir: noop,
            dirxml: noop,
            table: noop,
            assert: noop,
            count: noop,
            countReset: noop,
            time: noop,
            timeLog: noop,
            profile: noop,
            profileEnd: noop,
            timeStamp: noop,
            groupCollapsed: noop,
            groupEnd: noop
        };
    }

    // Check verbose flag (defined and true)
    function isVerboseEnabled() {
        return (typeof global.MAP_VERBOSE_LOG !== 'undefined' && global.MAP_VERBOSE_LOG === true);
    }

    // If verbose is enabled, expose the native console (keeps correct caller line)
    if (isVerboseEnabled()) {
        global.MapLogger = global.console || makeNoopLogger();
        return;
    }

    // If verbose is disabled, expose a no-op logger (no output, no errors)
    global.MapLogger = makeNoopLogger();

})(window);
// eof MapLogger

// cookie name suffix with a single leading underscore, derived from the banner settings, null when they cannot be read
function map_reset_postfix( settings )
{
	try {
		var s = ( typeof settings === 'string' ) ? JSON.parse( settings ) : settings;
		if( !s || typeof s !== 'object' ) return null;
		var t = s.cookie_reset_timestamp ? String( s.cookie_reset_timestamp ).replace( /^_+/, '' ) : '';
		return t ? '_' + t : '';
	}
	catch( e )
	{
		return null;
	}
}

// cookie name suffix of earlier versions without the shield, '' when there is none
function map_legacy_reset_postfix( settings )
{
	try {
		var s = ( typeof settings === 'string' ) ? JSON.parse( settings ) : settings;
		if( !s || typeof s !== 'object' ) return '';
		return s.cookie_reset_timestamp ? '_' + s.cookie_reset_timestamp : '';
	}
	catch( e )
	{
		return '';
	}
}

function map_apply_reset_postfix( postfix )
{
	MAP_POSTFIX = postfix;
	MAP_ACCEPTED_ALL_COOKIE_NAME = MAP_ACCEPTED_ALL_COOKIE_NAME + postfix;
	MAP_ACCEPTED_SOMETHING_COOKIE_NAME = MAP_ACCEPTED_SOMETHING_COOKIE_NAME + postfix;
	MAP_CONSENT_STATUS = MAP_CONSENT_STATUS + postfix;
	MAP_MICROSOFT_CONSENT_STATUS = MAP_MICROSOFT_CONSENT_STATUS + postfix;
	MAP_CLARITY_CONSENT_STATUS = MAP_CLARITY_CONSENT_STATUS + postfix;
	MAP_LAST_CONSENT_MODIFY_DATE = MAP_LAST_CONSENT_MODIFY_DATE + postfix;
	MAP_SYS.reset_postfix_applied = true;
}

//name of the mark left by an implicit consent, with the current reset suffix
function map_implicit_consent_name()
{
	return 'map_implicit_consent' + ( ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '' );
}

//true when the last recorded choice is the implicit consent: the mark carries the date of that choice
function map_implicit_consent_valid()
{
	try {
		if( typeof MAP_Cookie === 'undefined' ) return false;

		var mark = MAP_Cookie.read( map_implicit_consent_name() );

		if( !mark ) return false;

		// the date name carries the reset suffix without the shield and not with it
		var postfix = ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '';
		var dates = [ MAP_Cookie.read( MAP_LAST_CONSENT_MODIFY_DATE ), MAP_Cookie.read( 'map_last_c_m_date' ), MAP_Cookie.read( 'map_last_c_m_date' + postfix ) ].filter( function( x ) { return !!x; } );

		if( dates.indexOf( mark ) !== -1 ) return true;

		// a removed date leaves the mark alone with the implicit consent
		return !dates.length && MAP_Cookie.read( MAP_ACCEPTED_ALL_COOKIE_NAME ) === '1';
	}
	catch( e )
	{
		return false;
	}
}

//true when the site asks the opt-out signal to prevail, or the visitor's state has a section, and the browser sends it
function map_signal_strict()
{
	return typeof map_full_config !== 'undefined' && !!map_full_config && ( map_full_config.gpc_strict === true || map_section_block() ) &&
		map_gpc_active();
}

//true when no shield is on the page, or the shield on it is at least the given version
function map_shield_at_least( want )
{
	try {
		if( typeof CookieShield === 'undefined' || !CookieShield ) return true;
		if( typeof CookieShield.getVersion !== 'function' ) return false;

		var have = String( CookieShield.getVersion() ).split( '.' );

		for( var i = 0; i < want.length; i++ )
		{
			var n = parseInt( have[ i ], 10 );

			if( isNaN( n ) ) n = 0;
			if( n !== want[ i ] ) return n > want[ i ];
		}

		return true;
	}
	catch( e )
	{
		return false;
	}
}

//true when the shield on the page, if any, reads the refusal
function map_shield_refusal_ready()
{
	return map_shield_at_least( [ 1, 6, 5 ] );
}

//true when the shield on the page, if any, reads the stored state
function map_shield_state_ready()
{
	return map_shield_at_least( [ 1, 6, 6 ] );
}

//true when the shield on the page, if any, applies the refusal again; a shield still on its way counts as not ready
function map_shield_reapply_ready()
{
	try {
		if( MAP_SYS.shield_reapply_late === true ) return false;

		if( typeof map_shield_guard !== 'undefined' && ( typeof CookieShield === 'undefined' || !CookieShield ) )
		{
			MAP_SYS.shield_reapply_late = true;
			return false;
		}

		return map_shield_at_least( [ 1, 6, 7 ] );
	}
	catch( e )
	{
		return false;
	}
}

//the map_geo cookie, null when missing or unreadable
function map_geo_cookie()
{
	try {
		if( typeof MAP_Cookie === 'undefined' ) return null;

		var g = JSON.parse( MAP_Cookie.read( 'map_geo' ) || 'null' );

		return ( g && typeof g === 'object' && typeof g.country === 'string' && typeof g.native === 'string' ) ? g : null;
	}
	catch( e )
	{
		return null;
	}
}

//the states the page declares: undefined on a page made before them, null when there are none or the shield cannot honour them
function map_gpp_us_map()
{
	if( !( typeof map_full_config !== 'undefined' && !!map_full_config ) ) return undefined;

	var m = map_full_config.gpp_us_sections;

	if( typeof m === 'undefined' ) return undefined;
	if( !m || typeof m !== 'object' || Array.isArray( m ) || !map_shield_state_ready() ) return null;

	for( var k in m )
	{
		if( Object.prototype.hasOwnProperty.call( m, k ) ) return m;
	}

	return null;
}

//true when the visitor's state, from the map_geo cookie, has a section the page declares
function map_section_block()
{
	try {
		var m = map_gpp_us_map();
		var g = map_geo_cookie();

		if( !m || !g || g.country !== 'us' || typeof g.region !== 'string' || !/^[a-z]{2}$/.test( g.region ) ) return false;

		var sid = Object.prototype.hasOwnProperty.call( m, g.region ) ? m[ g.region ] : null;

		return typeof sid === 'number' && sid >= 8 && sid <= 23;
	}
	catch( e )
	{
		return false;
	}
}

//true when this tab gave up asking the state for a US cookie written without it
function map_geo_retry_given_up()
{
	try {
		return window.sessionStorage.getItem( 'map_geo_retry' ) === '1';
	}
	catch( e )
	{
		return false;
	}
}

//true while the zone is still owed: no valid map_geo cookie, or a US one without the state, and geolocation not finished
function map_geo_pending()
{
	if( typeof MAP_SYS !== 'undefined' && MAP_SYS && MAP_SYS.geo_resolved === true ) return false;

	var g = map_geo_cookie();

	if( !g ) return true;

	return g.country === 'us' && typeof g.region !== 'string' && !map_geo_retry_given_up();
}

//true while the stored consent of a visitor with the signal waits for the zone: nothing is recorded meanwhile
function map_signal_held()
{
	try {
		if( !( typeof map_full_config !== 'undefined' && !!map_full_config ) || map_full_config.geo_enabled !== true ) return false;
		if( !map_gpc_active() || map_signal_strict() ) return false;

		var m = map_gpp_us_map();

		if( m ) return map_geo_pending();
		if( typeof m !== 'undefined' ) return false;

		// a page made before the sections cannot tell which states have one
		var g = map_geo_cookie();

		return g ? g.country === 'us' : !( typeof MAP_SYS !== 'undefined' && MAP_SYS && MAP_SYS.geo_resolved === true );
	}
	catch( e )
	{
		return false;
	}
}

//name of the mark of a global refusal (letter r) and of a refusal of the advertising partners (letter p), with the current reset suffix
function map_refusal_mark_name()
{
	return 'map_refusal_mark' + ( ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '' );
}

//true when the mark carries the letter
function map_refusal_mark( letter )
{
	try {
		if( typeof MAP_Cookie === 'undefined' ) return false;

		var m = MAP_Cookie.read( map_refusal_mark_name() );

		return typeof m === 'string' && /^(rp|r|p)$/.test( m ) && m.indexOf( letter ) !== -1;
	}
	catch( e )
	{
		return false;
	}
}

//drops from the page cache the mark and the zone: another tab may have changed them
function map_forget_choice_cookies()
{
	try {
		if( typeof MAP_Cookie === 'undefined' || !MAP_Cookie._cookie_cache ) return;

		[ map_refusal_mark_name(), 'map_geo' ].forEach( function( n ) {
			delete MAP_Cookie._cookie_cache[ n ];
		});
	}
	catch( e ) {}
}

//the stored choice as the cookie has it now, leaving the page cache as it was: the page's own view, shared with the advertising module, does not change
function map_choice_cookie( name )
{
	var cache = ( typeof MAP_Cookie !== 'undefined' && MAP_Cookie._cookie_cache ) ? MAP_Cookie._cookie_cache : null;
	var had = !!cache && ( name in cache );
	var kept = had ? cache[ name ] : null;

	try {
		if( had ) delete cache[ name ];

		return MAP_Cookie.read( name );
	}
	catch( e )
	{
		return null;
	}
	finally
	{
		try {
			if( had ) cache[ name ] = kept;
			else if( cache ) delete cache[ name ];
		}
		catch( e ) {}
	}
}

//true after a global refusal of a visitor located in the United States, on a site that declares states: turning something back on asks the separate confirmation
function map_refusal_reactivation()
{
	try {
		// a refusal only applied again, with no request beside it, asks for nothing more
		if( map_reapply_alone() ) return false;

		var g = map_geo_cookie();

		if( !map_gpp_us_map() || !g || g.country !== 'us' ) return false;

		return map_refusal_mark( 'r' ) ||
			( map_choice_cookie( MAP_ACCEPTED_ALL_COOKIE_NAME ) === '-1' && map_choice_cookie( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) === '-1' );
	}
	catch( e )
	{
		return false;
	}
}

//true when the site keeps the refusal given from the banner
function map_refusal_keep_on()
{
	if( !( typeof map_full_config !== 'undefined' && !!map_full_config ) ) return false;

	return map_full_config.ccpa_no_proactive === true || ( map_full_config.us_refusal_keep === true && map_shield_refusal_ready() );
}

//the stored refusal: raw value, date in seconds (0 when missing or malformed), request mark; with seconds, the value to write at that date
function map_refusal_value( seconds )
{
	var out = { raw: '', date: 0, marked: false, next: '' };

	try {
		var v = ( typeof MAP_Cookie !== 'undefined' ) ? MAP_Cookie.read( map_ccpa_name( 'refusal' ) ) : null;

		if( typeof v === 'string' && /^\d{9,11}(\.r)?$/.test( v ) )
		{
			out.raw = v;
			out.date = parseInt( v, 10 );
			out.marked = ( v.slice( -2 ) === '.r' );
		}

		// the mark passes to a new date only over a refusal that is kept
		if( typeof seconds === 'number' ) out.next = String( seconds ) + ( ( out.marked && map_refusal_kept() ) ? '.r' : '' );
	}
	catch( e )
	{
		return { raw: '', date: 0, marked: false, next: ( typeof seconds === 'number' ) ? String( seconds ) : '' };
	}

	return out;
}

//true when a refusal given from the banner stands where the site keeps it
function map_refusal_kept()
{
	try {
		if( !map_refusal_keep_on() ) return false;
		if( typeof MAP_Cookie === 'undefined' ) return false;

		var date = map_refusal_value().date;

		if( !date ) return false;

		// a later withdrawal of the opt-out sets it aside, with or without the opt-out tab
		if( map_optout_withdrawal_prevails() && map_optout_read().wd >= date ) return false;

		return true;
	}
	catch( e )
	{
		return false;
	}
}

//the refusal kept only to be applied again: raw value, date in seconds (0 when missing or malformed)
function map_reapply_value()
{
	var out = { raw: '', date: 0 };

	try {
		var v = ( typeof MAP_Cookie !== 'undefined' ) ? MAP_Cookie.read( map_ccpa_name( 'reapply' ) ) : null;

		if( typeof v === 'string' && /^\d{9,11}$/.test( v ) ) out = { raw: v, date: parseInt( v, 10 ) };
	}
	catch( e )
	{
		return { raw: '', date: 0 };
	}

	return out;
}

//true when the page carries the setting that keeps refusals in the US zone without blocking
function map_reapply_keep_set()
{
	return typeof map_full_config !== 'undefined' && !!map_full_config && map_full_config.us_noblock_refusal === true;
}

//true when the setting is on and the shield on the page reads it as well
function map_reapply_keep_on()
{
	return map_reapply_keep_set() && map_shield_reapply_ready();
}

//true when the zone resolved on this page is the US one without blocking
function map_us_noblock_visitor()
{
	try {
		if( !( typeof MAP_SYS !== 'undefined' && MAP_SYS && MAP_SYS.geo_enabled && MAP_SYS.geo_resolved ) ) return false;

		return MAP_SYS.geo_eff_type === 'noblock' && map_geo_resolved_country() === 'us';
	}
	catch( e )
	{
		return false;
	}
}

//true when the map_geo cookie places the visitor in the US zone without blocking, with the rule of the shield
function map_us_noblock_cookie()
{
	try {
		var c = ( typeof map_full_config !== 'undefined' && map_full_config ) ? map_full_config : null;
		var g = map_geo_cookie();

		if( !c || !c.geo_enabled || !g || g.country.toLowerCase() !== 'us' || g.native !== 'noblock' ) return false;

		return !c.geo_sede_strong || !!( c.geo_force_optout && c.geo_force_optout[ g.country ] );
	}
	catch( e )
	{
		return false;
	}
}

//true when, in the given zone, a refusal stands that is only applied again: its own cookie, or a request that no longer counts as one
function map_reapply_holds( zone )
{
	try {
		if( zone !== true || !map_reapply_keep_on() ) return false;

		var dates = [ map_reapply_value().date ];

		if( !map_refusal_kept() ) dates.push( map_refusal_value().date );

		// a withdrawal of the opt-out not older than the refusal sets it aside
		var wd = map_optout_withdrawal_prevails() ? map_optout_read().wd : null;

		for( var i = 0; i < dates.length; i++ )
		{
			if( dates[ i ] && !( wd !== null && wd >= dates[ i ] ) ) return true;
		}

		return false;
	}
	catch( e )
	{
		return false;
	}
}

//true when a stored refusal is applied again once the choice cookies are gone: a kept refusal everywhere, the others only in the US zone without blocking
function map_refusal_reapply()
{
	return map_refusal_kept() || map_reapply_holds( map_us_noblock_visitor() );
}

//true when a refusal only applied again sets aside the implicit consent: the map_geo cookie stands for the zone until it is resolved
function map_reapply_voids()
{
	var resolved = typeof MAP_SYS !== 'undefined' && !!MAP_SYS && MAP_SYS.geo_resolved === true;

	return map_reapply_holds( resolved ? map_us_noblock_visitor() : map_us_noblock_cookie() );
}

//true when, in the US zone without blocking, a refusal only applied again stands alone: no request that counts, no signal, no opt-out
function map_reapply_alone()
{
	try {
		if( !map_reapply_keep_on() || !map_us_noblock_visitor() || !map_reapply_value().date ) return false;

		return !map_refusal_kept() && !map_gpc_active() && !map_optout_holds();
	}
	catch( e )
	{
		return false;
	}
}

//true when the request of a visitor may reach the archive: only the attempt, not the record
function map_refusal_archive_ready()
{
	return typeof map_full_config !== 'undefined' && !!map_full_config && !!map_full_config.geo_enabled;
}

//true when the kept refusal counts as an opt-out request
function map_refusal_honored()
{
	try {
		if( !map_refusal_kept() ) return false;

		return map_full_config.ccpa_no_proactive === true || map_refusal_archive_ready();
	}
	catch( e )
	{
		return false;
	}
}

//true when the stored refusal carries the mark of a request
function map_refusal_requested()
{
	return map_refusal_value().marked === true;
}

//true when the banner asks again over a kept refusal: 12 months after it, never with the strictest regulation
function map_refusal_banner_due()
{
	try {
		if( !map_refusal_kept() ) return false;
		if( map_full_config.us_refusal_keep !== true || map_full_config.ccpa_no_proactive === true ) return false;
		if( map_full_config.split_test && map_full_config.split_test.preview === true ) return false;
		if( map_optout_holds() || map_gpc_active() || map_signal_consent_valid() ) return false;
		if( typeof MAP_SYS !== 'undefined' && MAP_SYS && MAP_SYS.geo_enabled && !MAP_SYS.geo_resolved ) return false;

		var d = new Date( map_refusal_value().date * 1000 );

		d.setUTCMonth( d.getUTCMonth() + 12 );

		return Date.now() >= d.getTime();
	}
	catch( e )
	{
		return false;
	}
}

//true when the server of this page cannot rewrite the privacy request cookies
function map_optout_offhost( url )
{
	var host = '';

	try {
		host = new URL( url, window.location.href ).host;
	}
	catch( e )
	{
		host = '';
	}

	return host !== window.location.host;
}

//true when a visitor of the US zone gets no implicit consent: a refusal could not be kept on this host
function map_us_implicit_blocked()
{
	try {
		if( !map_refusal_keep_on() ) return false;
		if( !( typeof MAP_SYS !== 'undefined' && MAP_SYS && MAP_SYS.geo_enabled ) ) return false;
		if( !map_us_visitor() ) return false;

		var api = ( typeof map_ajax !== 'undefined' && map_ajax ) ? map_ajax : null;

		if( !api || typeof api.api_url !== 'string' || api.api_url === '' ) return false;

		return map_optout_offhost( api.api_url );
	}
	catch( e )
	{
		return false;
	}
}

//true when the opt-out signal is honoured, or a kept refusal counts as one
function map_optout_strict()
{
	return map_signal_strict() || map_refusal_kept();
}

//name of a privacy request cookie, never with the reset suffix
function map_ccpa_name( key )
{
	switch( key )
	{
		case 'optout': return ( typeof MAP_CCPA_OPTOUT_COOKIE_NAME !== 'undefined' ) ? MAP_CCPA_OPTOUT_COOKIE_NAME : 'map_ccpa_optout';
		case 'wd': return ( typeof MAP_CCPA_OPTOUT_WD_COOKIE_NAME !== 'undefined' ) ? MAP_CCPA_OPTOUT_WD_COOKIE_NAME : 'map_ccpa_optout_wd';
		case 'ex': return ( typeof MAP_CCPA_OPTOUT_EX_COOKIE_NAME !== 'undefined' ) ? MAP_CCPA_OPTOUT_EX_COOKIE_NAME : 'map_ccpa_optout_ex';
		case 'limit': return ( typeof MAP_CCPA_LIMIT_COOKIE_NAME !== 'undefined' ) ? MAP_CCPA_LIMIT_COOKIE_NAME : 'map_ccpa_limit';
		case 'limit_wd': return ( typeof MAP_CCPA_LIMIT_WD_COOKIE_NAME !== 'undefined' ) ? MAP_CCPA_LIMIT_WD_COOKIE_NAME : 'map_ccpa_limit_wd';
		case 'prof': return ( typeof MAP_CCPA_PROF_COOKIE_NAME !== 'undefined' ) ? MAP_CCPA_PROF_COOKIE_NAME : 'map_ccpa_prof';
		case 'prof_wd': return ( typeof MAP_CCPA_PROF_WD_COOKIE_NAME !== 'undefined' ) ? MAP_CCPA_PROF_WD_COOKIE_NAME : 'map_ccpa_prof_wd';
		case 'renew': return ( typeof MAP_CCPA_RENEW_COOKIE_NAME !== 'undefined' ) ? MAP_CCPA_RENEW_COOKIE_NAME : 'map_ccpa_renew';
		case 'refusal': return ( typeof MAP_US_REFUSAL_COOKIE_NAME !== 'undefined' ) ? MAP_US_REFUSAL_COOKIE_NAME : 'map_us_refusal';
		case 'reapply': return ( typeof MAP_US_REAPPLY_COOKIE_NAME !== 'undefined' ) ? MAP_US_REAPPLY_COOKIE_NAME : 'map_us_reapply';
	}

	return '';
}

//privacy request cookies, each null (or empty) when missing or malformed
function map_optout_read()
{
	var out = { optout: null, last: null, wd: null, ex: [], limit: null, limit_wd: null, prof: null, prof_wd: null };

	try {
		if( typeof MAP_Cookie === 'undefined' ) return out;

		var num = function( key ) {
			var v = MAP_Cookie.read( map_ccpa_name( key ) );
			return ( typeof v === 'string' && /^\d{9,11}$/.test( v ) ) ? parseInt( v, 10 ) : null;
		};

		var o = MAP_Cookie.read( map_ccpa_name( 'optout' ) );
		var m = ( typeof o === 'string' ) ? /^(\d{9,11})\.(\d{9,11})$/.exec( o ) : null;

		if( m )
		{
			out.optout = parseInt( m[1], 10 );
			out.last = parseInt( m[2], 10 );
		}

		var e = MAP_Cookie.read( map_ccpa_name( 'ex' ) );

		if( typeof e === 'string' && /^[cg][a-z0-9_]{1,40}(\.[cg][a-z0-9_]{1,40}){0,49}$/.test( e ) ) out.ex = e.split( '.' );

		out.wd = num( 'wd' );
		out.limit = num( 'limit' );
		out.limit_wd = num( 'limit_wd' );
		out.prof = num( 'prof' );
		out.prof_wd = num( 'prof_wd' );
	}
	catch( e )
	{
		return { optout: null, last: null, wd: null, ex: [], limit: null, limit_wd: null, prof: null, prof_wd: null };
	}

	return out;
}

//true when the withdrawal is later than the opt-out, or alone; on the same second the opt-out wins
function map_optout_withdrawal_prevails()
{
	var r = map_optout_read();

	return r.wd !== null && ( r.optout === null || r.wd > r.optout );
}

//true when the opt-out mark is present and not withdrawn
function map_optout_holds()
{
	return map_optout_read().optout !== null && !map_optout_withdrawal_prevails();
}

//true when the visitor asked to limit the use of sensitive personal information, not withdrawn later
function map_limit_holds()
{
	var r = map_optout_read();

	return r.limit !== null && !( r.limit_wd !== null && r.limit_wd > r.limit );
}

//the browser opt-out signal, set aside only by a later withdrawal where the site shows it
function map_gpc_active()
{
	if( !( typeof navigator !== 'undefined' && navigator.globalPrivacyControl === true ) ) return false;

	var c = ( typeof map_full_config !== 'undefined' && map_full_config ) ? map_full_config : null;

	return !( c && c.ccpa_optout_tab === true && map_optout_withdrawal_prevails() );
}

//true when the visitor counts as a United States visitor: geolocation off, not resolved yet, unknown country, Tor or resolved in the US
function map_us_visitor()
{
	try {
		if( !( typeof MAP_SYS !== 'undefined' && MAP_SYS && MAP_SYS.geo_enabled ) ) return true;
		if( !MAP_SYS.geo_resolved ) return true;

		var country = ( typeof MAP_SYS.geo_country === 'string' ) ? MAP_SYS.geo_country.toLowerCase() : '';

		return country === '' || country === 'unknown' || country === 't1' || country === 'us';
	}
	catch( e )
	{
		return true;
	}
}

//country resolved by geolocation, lower case; '' while it is not known
function map_geo_resolved_country()
{
	try {
		if( !( typeof MAP_SYS !== 'undefined' && MAP_SYS && MAP_SYS.geo_resolved ) ) return '';

		return ( typeof MAP_SYS.geo_country === 'string' ) ? MAP_SYS.geo_country.toLowerCase() : '';
	}
	catch( e )
	{
		return '';
	}
}

//true when precise geolocation stays out of the general acceptance for this visitor: geolocation off, country not known yet, or resolved in the US
function map_sf1_scope_visitor()
{
	try {
		if( !( typeof MAP_SYS !== 'undefined' && MAP_SYS && MAP_SYS.geo_enabled ) ) return true;

		var country = map_geo_resolved_country();

		return country === '' || country === 'us';
	}
	catch( e )
	{
		return true;
	}
}

//how the site treats precise geolocation of the advertising partners: 'separate', 'off' or ''
function map_iab_sf1_mode()
{
	var mode = ( typeof map_full_config !== 'undefined' && !!map_full_config ) ? map_full_config.iab_sf1_mode : '';

	return ( mode === 'separate' || mode === 'off' ) ? mode : '';
}

//true when the consent requests after an opt-out cannot be offered to this visitor; the page config and the panel markup, the stricter wins
function map_optout_consent_flows_off()
{
	return map_optout_flows_unavailable() && map_us_visitor();
}

//true when the site cannot offer the consent requests after an opt-out, whatever the visitor
function map_optout_flows_unavailable()
{
	var off = typeof map_full_config !== 'undefined' && !!map_full_config && map_full_config.optout_consent_flows === false;

	if( !off )
	{
		try {
			var box = ( typeof MAP !== 'undefined' && MAP && MAP.settingsModal ) ? MAP.settingsModal.querySelector( '#map-ccpa-confirm' ) : null;

			off = !!box && box.getAttribute( 'data-map-ccpa-flows' ) === '0';
		}
		catch( e )
		{
			off = false;
		}
	}

	return off;
}

//true when the banner asks again: 24 months after the last request, without the signal and with the zone known
function map_optout_banner_due()
{
	try {
		if( typeof map_full_config !== 'undefined' && !!map_full_config && map_full_config.ccpa_no_proactive === true ) return false;
		if( !map_optout_holds() || map_gpc_active() ) return false;
		if( typeof MAP_SYS !== 'undefined' && MAP_SYS && MAP_SYS.geo_enabled && !MAP_SYS.geo_resolved ) return false;

		var d = new Date( map_optout_read().last * 1000 );

		d.setUTCMonth( d.getUTCMonth() + 24 );

		return Date.now() >= d.getTime();
	}
	catch( e )
	{
		return false;
	}
}

//token of a service from its consent cookie name, '' when it has none
function map_optout_item_token( name )
{
	if( typeof name !== 'string' || name.indexOf( 'map_cookie_' ) !== 0 ) return '';

	var postfix = ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '';
	var id = name.slice( 11 );

	if( postfix && id.length > postfix.length && id.slice( -postfix.length ) === postfix ) id = id.slice( 0, -postfix.length );

	return /^[a-z0-9_]{1,40}$/.test( id ) ? 'c' + id : '';
}

//true when a Consent Mode key is granted in its stored state
function map_optout_key_granted( key )
{
	var postfix = ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '';
	var name = ( typeof MAP_CONSENT_STATUS !== 'undefined' ) ? MAP_CONSENT_STATUS : 'map_consent_status' + postfix;

	if( key.indexOf( 'clarity_' ) === 0 ) name = ( typeof MAP_CLARITY_CONSENT_STATUS !== 'undefined' ) ? MAP_CLARITY_CONSENT_STATUS : 'map_clarity_consent_status' + postfix;
	else if( key.indexOf( 'microsoft_' ) === 0 ) name = ( typeof MAP_MICROSOFT_CONSENT_STATUS !== 'undefined' ) ? MAP_MICROSOFT_CONSENT_STATUS : 'map_microsoft_consent_status' + postfix;

	var raw = MAP_Cookie.read( name );

	return typeof raw === 'string' && ( '|' + raw + '|' ).indexOf( '|' + key + ':true|' ) !== -1;
}

//true when the token is listed among the exceptions and its service or key is still allowed
function map_optout_excepted( token )
{
	try {
		if( typeof token !== 'string' || !/^[cg][a-z0-9_]{1,40}$/.test( token ) ) return false;
		if( map_optout_read().ex.indexOf( token ) === -1 ) return false;

		var postfix = ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '';

		if( token.charAt( 0 ) === 'c' ) return MAP_Cookie.read( 'map_cookie_' + token.slice( 1 ) + postfix ) === '1';

		return map_optout_key_granted( token.slice( 1 ) );
	}
	catch( e )
	{
		return false;
	}
}

//true when the preferences panel has the switches of a Consent Mode, from the page config or else from the panel; null when unknown
function map_optout_cmode_switches( vendor )
{
	try {
		var c = ( typeof map_full_config !== 'undefined' && map_full_config ) ? map_full_config : null;

		if( c && c.cmode_switches && typeof c.cmode_switches === 'object' ) return c.cmode_switches[ vendor ] === true;

		var modal = ( typeof MAP !== 'undefined' && MAP && MAP.settingsModal && MAP.consentModeServices && MAP.consentModeServices[ vendor ] ) ? MAP.settingsModal : null;

		return modal ? !!modal.querySelector( '.map-consent-mode-preference-checkbox.' + MAP.consentModeServices[ vendor ].cls ) : null;
	}
	catch( e )
	{
		return null;
	}
}

//Consent Mode keys left granted under the opt-out: the listed keys, and without switches the signals of the listed services
function map_optout_excepted_keys()
{
	var out = {};

	try {
		map_optout_read().ex.forEach( function( t ) { if( t.charAt( 0 ) === 'g' && map_optout_excepted( t ) ) out[ t.slice( 1 ) ] = true; } );

		if( !( typeof MAP !== 'undefined' && MAP && MAP.consentModeServices ) ) return out;

		var c = ( typeof map_full_config !== 'undefined' && map_full_config ) ? map_full_config : null;
		var active = ( c && c.cookie_api_key_remote_id_map_active && typeof c.cookie_api_key_remote_id_map_active === 'object' ) ? c.cookie_api_key_remote_id_map_active : {};

		Object.keys( MAP.consentModeServices ).forEach( function( v ) {
			var rule = MAP.consentModeServices[ v ];

			if( map_optout_cmode_switches( v ) !== false ) return;

			Object.keys( rule.services ).forEach( function( api_key ) {
				var token = Object.prototype.hasOwnProperty.call( active, api_key ) ? map_optout_item_token( active[ api_key ] ) : '';

				if( token && map_optout_excepted( token ) ) rule.services[ api_key ].forEach( function( k ) { out[k] = true; } );
			});
		});
	}
	catch( e )
	{
		return out;
	}

	return out;
}

//name of the mark left by a consent saved from the preferences panel against the signal, with the current reset suffix
function map_signal_consent_name()
{
	return 'map_gpc_consent' + ( ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '' );
}

//name of the mark of the complete «accept all» of the advertising partners, with the current reset suffix
function map_iab_optin_name()
{
	return 'map_iab_optin' + ( ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '' );
}

//the Google advertising signals an «accept all» of the advertising partners turned on and still owns, from its mark (date~letters)
function map_iab_optin_keys()
{
	try {
		var v = ( typeof MAP_Cookie !== 'undefined' ) ? ( MAP_Cookie.read( map_iab_optin_name() ) || '' ) : '';
		var letters = ( /^\S{1,64}$/.test( v ) && v.indexOf( '~' ) !== -1 ) ? v.slice( v.lastIndexOf( '~' ) + 1 ) : '';
		var map = { s: 'ad_storage', d: 'ad_user_data', p: 'ad_personalization' };

		return letters.split( '' ).filter( function( l ) { return !!map[ l ]; } ).map( function( l ) { return map[ l ]; } );
	}
	catch( e )
	{
		return [];
	}
}

//true when an «accept all» of the advertising partners given without the signal is set aside by the signal now honoured
function map_iab_optin_voided()
{
	try {
		if( typeof MAP_Cookie === 'undefined' || !/^\S{1,64}$/.test( MAP_Cookie.read( map_iab_optin_name() ) || '' ) ) return false;

		return map_gpc_active() && map_optout_strict();
	}
	catch( e )
	{
		return false;
	}
}

//a consent state without the Google signals of an «accept all» that the signal sets aside
function map_iab_optin_mask( consent )
{
	try {
		if( !consent || typeof consent !== 'object' || !map_iab_optin_voided() ) return consent;

		var out = {};

		Object.keys( consent ).forEach( function( k ) { out[k] = consent[k]; } );
		map_iab_optin_keys().forEach( function( k ) { if( k in out ) out[k] = 'denied'; } );

		return out;
	}
	catch( e )
	{
		return consent;
	}
}

//true when the last recorded choice carries that mark: the mark holds the date of the choice
function map_signal_consent_valid()
{
	try {
		if( typeof MAP_Cookie === 'undefined' ) return false;

		var mark = MAP_Cookie.read( map_signal_consent_name() );

		if( !mark ) return false;

		var postfix = ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '';

		return [ MAP_LAST_CONSENT_MODIFY_DATE, 'map_last_c_m_date', 'map_last_c_m_date' + postfix ].some( function( n ) { return MAP_Cookie.read( n ) === mark; } );
	}
	catch( e )
	{
		return false;
	}
}

//true when the advertising choice can be read: no advertising module on the page, the module has its vendor list, or nothing it stores can count
function map_iab_choice_known()
{
	var on = typeof map_full_config !== 'undefined' && !!map_full_config && !!map_full_config.load_iab_tcf;
	var sys = ( typeof MAP_SYS !== 'undefined' && !!MAP_SYS ) ? MAP_SYS : null;

	if( !on || ( sys && sys.iab_full_init_done === true ) ) return true;

	// a refusal waiting for the module; a waiting acceptance is not known yet
	if( sys && sys.iab_pending_consent === 'deny' ) return true;
	if( sys && sys.iab_pending_consent ) return false;

	// the module realigns a stored string that grants something to these choice cookies
	if( !map_choice_cookies_duplicated() && map_choice_cookie( MAP_ACCEPTED_ALL_COOKIE_NAME ) === '-1' && map_choice_cookie( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) === '-1' ) return true;

	return map_iab_stored_consent() === false;
}

//true when a choice cookie name is set twice, under two domains or paths
function map_choice_cookies_duplicated()
{
	try {
		var names = MAP_Cookie.getCookieNameList();
		var count = function( n ) { return names.filter( function( x ) { return x === n; } ).length; };

		return count( MAP_ACCEPTED_ALL_COOKIE_NAME ) > 1 || count( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) > 1;
	}
	catch( e )
	{
		return true;
	}
}

//what the stored advertising string grants before the module reads it: true something, false nothing, null unknown
function map_iab_stored_consent()
{
	try {
		var c = ( typeof map_full_config !== 'undefined' && map_full_config ) ? map_full_config : null;
		var postfix = ( c && c.cookie_reset_timestamp ) ? '_' + c.cookie_reset_timestamp : ( ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '' );

		// a cross-domain copy replaces the local one when the module starts
		if( c && c.iab_bridge_url && !( typeof MAP_SYS !== 'undefined' && MAP_SYS && MAP_SYS.iab_early_init_done === true ) ) return null;

		var tc = localStorage.getItem( 'MAP_IABTCF' + postfix );
		var core = ( typeof tc === 'string' ) ? tc.split( '.' )[ 0 ].replace( /-/g, '+' ).replace( /_/g, '/' ) : '';

		if( !/^[A-Za-z0-9+\/]{40,}$/.test( core ) ) return null;

		var raw = atob( core + '===='.slice( ( core.length % 4 ) || 4 ) );
		var size = raw.length * 8;
		var bit = function( i ) { return ( raw.charCodeAt( i >> 3 ) >> ( 7 - ( i & 7 ) ) ) & 1; };
		var num = function( at, len ) { var v = 0; for( var i = 0; i < len; i++ ) v = v * 2 + bit( at + i ); return v; };

		// core string of TCF version 2: special features 140-151, purpose consents 152-175, vendor consents from 213
		if( size < 242 || num( 0, 6 ) !== 2 ) return null;

		for( var p = 140; p < 176; p++ ) if( bit( p ) ) return true;

		var max = num( 213, 16 );

		if( bit( 229 ) ) { if( num( 230, 12 ) > 0 ) return true; }
		else
		{
			if( size < 230 + max ) return null;
			for( var v = 0; v < max; v++ ) if( bit( 230 + v ) ) return true;
		}

		var ac = localStorage.getItem( 'MAP_GoogleVendors' + postfix );

		if( typeof ac === 'string' && ac !== '' && ac !== '1~' ) return true;
		if( String( localStorage.getItem( 'MAP_GoogleVendorsAll' + postfix ) ) === '2' ) return true;

		return false;
	}
	catch( e )
	{
		return null;
	}
}

//true when the preferences panel can show the opt-out status: panel present, outside the A/B preview, full configuration on the page
function map_optout_status_ready()
{
	try {
		var m = ( typeof MAP !== 'undefined' && MAP ) ? MAP : null;

		if( !m || !m.settingsModal || m.isSplitPreview() ) return false;
		if( !( typeof map_full_config !== 'undefined' && !!map_full_config ) ) return false;

		return true;
	}
	catch( e )
	{
		return false;
	}
}

//true when the browser signal is treated as an opt-out for this visitor: it prevails, or the zone without blocking is known
function map_gpc_treated()
{
	if( map_signal_strict() ) return true;

	var sys = ( typeof MAP_SYS !== 'undefined' && MAP_SYS ) ? MAP_SYS : null;

	return !!( sys && sys.geo_enabled && sys.geo_resolved && sys.geo_eff_type === 'noblock' );
}

//true when the opt-out request may be shown as honored; true reads the advertising choice from the switches
function map_optout_honored( iabFromSwitches )
{
	try {
		var m = ( typeof MAP !== 'undefined' && MAP ) ? MAP : null;

		if( !map_optout_status_ready() ) return false;

		// before its vendor list the advertising module reports no choice at all
		if( iabFromSwitches !== true && !map_iab_choice_known() ) return false;

		// never next to a service, a consent mode switch or an advertising purpose turned on
		if( m.hasPositiveChoice( iabFromSwitches === true ) ) return false;

		// a choice made switch by switch can refuse everything as well
		var refused = MAP_Cookie.read( MAP_ACCEPTED_ALL_COOKIE_NAME ) === '-1' &&
			MAP_SYS.some_positive_consent_given !== true;

		// only an opt-out request, a signal honoured or a kept refusal, never a plain refusal
		var signal = map_gpc_active() && !map_signal_consent_valid() && ( refused || map_signal_strict() );
		var kept = map_refusal_honored() && !map_signal_consent_valid() && map_refusal_requested();

		return map_optout_holds() || signal || kept;
	}
	catch( e )
	{
		return false;
	}
}

//true when the signal, a kept refusal or the wait for the zone sets aside a stored consent
function map_signal_overrides()
{
	try {
		if( !map_optout_strict() && !map_signal_held() ) return false;
		if( MAP_Cookie.read( MAP_ACCEPTED_ALL_COOKIE_NAME ) !== '1' && MAP_Cookie.read( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) !== '1' ) return false;

		return !map_signal_consent_valid();
	}
	catch( e )
	{
		return false;
	}
}

//why a stored consent no longer holds: 'optout', 'gpc', 'reapply', 'block' or ''
function map_implicit_consent_void()
{
	try {
		if( map_optout_holds() ) return 'optout';
		if( map_signal_overrides() ) return 'gpc';
		if( !map_implicit_consent_valid() ) return '';
		if( map_gpc_active() ) return 'gpc';
		if( map_reapply_voids() ) return 'reapply';

		var c = ( typeof map_full_config !== 'undefined' && map_full_config ) ? map_full_config : null;
		if( !c || !c.geo_enabled ) return '';

		var g = JSON.parse( MAP_Cookie.read( 'map_geo' ) || 'null' );
		if( !g || !g.country || !g.native ) return '';
		if( g.native === 'block' ) return 'block';
		if( c.geo_sede_strong && !( c.geo_force_optout && c.geo_force_optout[ g.country ] ) ) return 'block';

		return '';
	}
	catch( e )
	{
		return '';
	}
}

//a stored consent state read back after a refusal of everything, or under the opt-out, never grants anything but the exceptions
function map_refusal_safe( consent )
{
	try {
		if( !consent || typeof consent !== 'object' ) return consent;

		consent = map_iab_optin_mask( consent );

		var holds = map_optout_holds();

		if( !holds && ( MAP_Cookie.read( MAP_ACCEPTED_ALL_COOKIE_NAME ) !== '-1' || MAP_Cookie.read( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) !== '-1' ) ) return consent;

		// only the signals that the choices govern, the others are left as stored
		var governed = {};
		if( typeof MAP !== 'undefined' && MAP && MAP.consentModeServices )
		{
			Object.keys( MAP.consentModeServices ).forEach( function( v ) { MAP.consentModeServices[ v ].keys.forEach( function( k ) { governed[k] = true; } ); } );
		}

		var kept = holds ? map_optout_excepted_keys() : {};

		var out = {};
		Object.keys( consent ).forEach( function( k ) { out[k] = ( consent[k] === 'granted' && governed[k] && !kept[k] ) ? 'denied' : consent[k]; } );

		return out;
	}
	catch( e )
	{
		return consent;
	}
}

//true when a stored choice exists and still holds, the condition to restore a stored consent state; under the opt-out it is restored masked
function map_stored_choice_holds()
{
	try {
		var why = map_implicit_consent_void();

		return ( MAP_Cookie.exists( MAP_ACCEPTED_ALL_COOKIE_NAME ) || MAP_Cookie.exists( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) ) &&
			( !why || why === 'optout' );
	}
	catch( e )
	{
		return false;
	}
}

//a gesture of the kind given around fn: one write of the consent cookie when the facade is on, fn alone otherwise
function map_cookie_gesture( kind, fn, opts )
{
	if( typeof MAP_Cookie !== 'undefined' && MAP_Cookie && typeof MAP_Cookie.gesture === 'function' ) return MAP_Cookie.gesture( kind, fn, opts );

	return fn();
}

//true when the consent cookie of this page is read and written through the facade
function map_cookie_on()
{
	return typeof map_cookie_state !== 'undefined' && !!map_cookie_state && map_cookie_state.on === true;
}

//true when a write of the consent cookie is pending; a MAP_Cookie without pending() is never pending
function map_cookie_pending()
{
	try {
		return typeof MAP_Cookie !== 'undefined' && !!MAP_Cookie && typeof MAP_Cookie.pending === 'function' && MAP_Cookie.pending() === true;
	}
	catch( e )
	{
		return false;
	}
}

if( !( typeof MAP_JSCOOKIE_SHIELD !== 'undefined' && MAP_JSCOOKIE_SHIELD ) )
{
	window.MAP_POSTFIX = '';
	window.MAP_ACCEPTED_ALL_COOKIE_NAME = 'map_accepted_all_cookie_policy';
	window.MAP_ACCEPTED_SOMETHING_COOKIE_NAME = 'map_accepted_something_cookie_policy';
	window.MAP_CONSENT_STATUS = 'map_consent_status';
	window.MAP_MICROSOFT_CONSENT_STATUS = 'map_microsoft_consent_status';
	window.MAP_CLARITY_CONSENT_STATUS = 'map_clarity_consent_status';
	window.MAP_USER_UUID = 'map_user_uuid';
	window.MAP_LAST_CONSENT_MODIFY_DATE = 'map_last_c_m_date';

	var map_eval_postfix = ( typeof map_cookiebar_settings !== 'undefined' ) ? map_reset_postfix( map_cookiebar_settings ) : null;
	if( map_eval_postfix !== null ) map_apply_reset_postfix( map_eval_postfix );

	MapLogger.debug( MAP_SYS.maplog + 'MAP_POSTFIX=' + MAP_POSTFIX );
}

window.MAP_TRANSPORT_COOKIE_NAME = 'map_tp';
window.MAP_GEO_TRANSPORT_COOKIE_NAME = 'map_geo_tp';

window.MAP_CCPA_OPTOUT_COOKIE_NAME = 'map_ccpa_optout';
window.MAP_CCPA_OPTOUT_WD_COOKIE_NAME = 'map_ccpa_optout_wd';
window.MAP_CCPA_OPTOUT_EX_COOKIE_NAME = 'map_ccpa_optout_ex';
window.MAP_CCPA_LIMIT_COOKIE_NAME = 'map_ccpa_limit';
window.MAP_CCPA_LIMIT_WD_COOKIE_NAME = 'map_ccpa_limit_wd';
window.MAP_CCPA_PROF_COOKIE_NAME = 'map_ccpa_prof';
window.MAP_CCPA_PROF_WD_COOKIE_NAME = 'map_ccpa_prof_wd';
window.MAP_CCPA_RENEW_COOKIE_NAME = 'map_ccpa_renew';
window.MAP_US_REFUSAL_COOKIE_NAME = 'map_us_refusal';
window.MAP_US_REAPPLY_COOKIE_NAME = 'map_us_reapply';

// the shield on the page when this script runs
map_shield_reapply_ready();

window.MAP_SVG_VIDEO = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' width='48' height='48' fill='currentColor' aria-hidden='true'><path fill-rule='evenodd' d='M4 5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H4zm6 3.5 6 3.5-6 3.5v-7z'/></svg>";
window.MAP_SVG_MAPS = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' width='48' height='48' fill='currentColor' aria-hidden='true'><path d='M20.5 3l-.16.03L15 5.1 9 3 3.36 4.9c-.21.07-.36.25-.36.48V20.5c0 .28.22.5.5.5l.16-.03L9 18.9l6 2.1 5.64-1.9c.21-.07.36-.25.36-.48V3.5c0-.28-.22-.5-.5-.5zM15 19l-6-2.11V5l6 2.11V19z'/></svg>";

// the cookies of the page as the browser gives them, every copy of a name, in their order: [ [ name, value ], ... ]
function map_cookie_jar()
{
	var out = [];

	try {
		var parts = document.cookie.split( ';' );

		for( var i = 0; i < parts.length; i++ )
		{
			var p = parts[i].replace( /^\s+/, '' );
			var k = p.indexOf( '=' );

			if( k > 0 ) out.push( [ p.substring( 0, k ), p.substring( k + 1 ) ] );
		}
	}
	catch( e )
	{
		MapLogger.debug( e );
	}

	return out;
}

// the text of the cookies of the page
function map_cookie_text()
{
	try {
		return String( document.cookie );
	}
	catch( e )
	{
		return '';
	}
}

// writes one cookie as given, the expiry in milliseconds (null for the session), on the scope of the page; no other copy is touched
function map_cookie_put( phys, name, value, exp, domain )
{
	try {
		var scope = ( phys && typeof phys._buildDomainStr === 'function' ) ? phys._buildDomainStr( domain ) : '';
		var security = ( phys && typeof phys._buildSecurityStr === 'function' ) ? phys._buildSecurityStr() : '';

		document.cookie = name + '=' + ( '' + value ).replace( /[;\r\n]/g, '' ) + ( exp === null ? '' : '; expires=' + new Date( exp ).toUTCString() ) + '; path=/' + scope + security;
	}
	catch( e )
	{
		MapLogger.debug( e );
	}
}

if( typeof MAP_Cookie === 'undefined' )
{
	if( typeof MAP_UA_NO_COOKIE_SET === 'undefined' )
	{
		var MAP_UA_NO_COOKIE_SET = ["Cookiebot", "cookiebot.com", "CookieHubVerify", "TermlyBot"];
	}

	window.MAP_Cookie = {
		_isNoSetResult: null,
		_isUserAgentNoCookieSet: function () {
			if (this._isNoSetResult !== null) return this._isNoSetResult;
			var userAgent = ( navigator?.userAgent || '' ).toLowerCase();
			this._isNoSetResult = MAP_UA_NO_COOKIE_SET.some(function(f){
				return userAgent.includes( f.toLowerCase() );
			});
			return this._isNoSetResult;
		},
		_cookie_cache: {},
		// bare and lower case, '' when there is none
		_effectiveDomain: function( domain ) {
			var e = domain || ( typeof MAP_SYS !== 'undefined' && MAP_SYS ? MAP_SYS.cookie_domain : null ) ||
				( typeof map_full_config !== 'undefined' && map_full_config ? map_full_config.cookie_domain : null );
			if( typeof e !== 'string' || e === '' ) return '';
			return ( e.charAt( 0 ) === '.' ? e.substring( 1 ) : e ).toLowerCase();
		},
		_domainApplies: function( domain ) {
			var bare = this._effectiveDomain( domain );
			var host = window.location.hostname;
			if( bare === '' ) return false;
			return host === bare || ( host.length > bare.length && host.slice( -( bare.length + 1 ) ) === '.' + bare );
		},
		// host-only when the page host is not under the domain
		_buildDomainStr: function( domain ) {
			return this._domainApplies( domain ) ? '; domain=.' + this._effectiveDomain( domain ) : '';
		},
		_cleanupAllowed: function( domain ) {
			return this._domainApplies( domain ) && typeof map_full_config !== 'undefined' && !!map_full_config && !!map_full_config.cookie_domain_tracked;
		},
		// only the names this plugin writes, with or without the reset suffix
		_isOwnName: function( name ) {
			return typeof name === 'string' && /^(map_(accepted_all_cookie_policy|accepted_something_cookie_policy|consent_status|microsoft_consent_status|clarity_consent_status|user_uuid|last_c_m_date|implicit_consent|gpc_consent|iab_optin|refusal_mark|cookie_\d+|cookie__c\d+)(_\w+)?|map_geo|map_geo_tp|map_tp|map_gtm_gw_reported|map_banner_variant|map_ccpa_optout|map_ccpa_optout_wd|map_ccpa_optout_ex|map_ccpa_limit|map_ccpa_limit_wd|map_ccpa_prof|map_ccpa_prof_wd|map_ccpa_renew|map_us_refusal|map_us_reapply|map_iab_sf1_rev|map_c|map_t|MAP_GMTString(_\w+)?)$/.test( name );
		},
		// removes the legacy host-only variant of the same name, never through _buildDomainStr
		_killHostOnly: function( name ) {
			try {
				document.cookie = name + "=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/" + this._buildSecurityStr();
				if( this._cookie_cache ) delete this._cookie_cache[name];
			}
			catch( e )
			{
				MapLogger.debug( e );
			}
		},
		dropHostOnlyDuplicates: function() {
			try {
				if( this._isUserAgentNoCookieSet() || !this._cleanupAllowed() ) return;
				var seen = Object.create( null );
				var list = this.getCookieNameList();
				for( var i = 0; i < list.length; i++ )
				{
					if( list[i] === 'map_c' || list[i] === 'map_t' ) continue;
					if( this._isOwnName( list[i] ) && seen[ list[i] ] ) this._killHostOnly( list[i] );
					seen[ list[i] ] = 1;
				}
			}
			catch( e )
			{
				MapLogger.debug( e );
			}
		},
		_buildSecurityStr: function() {
			var sameSite = '; SameSite=Lax';
			var secure   = ( window.location.protocol === 'https:' ) ? '; Secure' : '';
			return sameSite + secure;
		},
		set: function(name, value, days, domain = null ) {
			if( this._isUserAgentNoCookieSet() )
			{
				return null;
			}
			try {
				if (days) {
					var date = new Date();
					date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
					var expires = "; expires=" + date.toGMTString();
				} else
					var expires = "";
				if( this._cleanupAllowed( domain ) && this._isOwnName( name ) ) this._killHostOnly( name );
				document.cookie = name + "=" + ( "" + value ).replace( /[;\r\n]/g, "" ) + expires + "; path=/" + this._buildDomainStr( domain ) + this._buildSecurityStr();
				if( this._cookie_cache ) delete this._cookie_cache[name];
			}
			catch( e )
			{
				MapLogger.debug( e );
				return null;
			}
		},
		setGMTString: function( name, value, GMTString, domain = null ) {
			if( this._isUserAgentNoCookieSet() )
			{
				return null;
			}
			try {
				var expires = "; expires=" + GMTString;
				if( this._cleanupAllowed( domain ) && this._isOwnName( name ) ) this._killHostOnly( name );
				document.cookie = name + "=" + ( "" + value ).replace( /[;\r\n]/g, "" ) + expires + "; path=/" + this._buildDomainStr( domain ) + this._buildSecurityStr();
				if( this._cookie_cache ) delete this._cookie_cache[name];
			}
			catch( e )
			{
				MapLogger.debug( e );
				return null;
			}
		},
		read: function (name) {
			if( this._cookie_cache && name in this._cookie_cache ) return this._cookie_cache[name];
			try {
				var nameEQ = name + "=";
				var ca = document.cookie.split(';');
				for (var i = 0; i < ca.length; i++) {
					var c = ca[i];
					while (c.charAt(0) == ' ') {
						c = c.substring(1, c.length);
					}
					if (c.indexOf(nameEQ) === 0) {
						var val = c.substring(nameEQ.length, c.length);
						if( this._cookie_cache ) this._cookie_cache[name] = val;
						return val;
					}
				}
				if( this._cookie_cache ) this._cookie_cache[name] = null;
				return null;
			}
			catch( e )
			{
				MapLogger.debug( e );
				return null;
			}
		},
		exists: function (name) {
			return (this.read(name) !== null);
		},
		delete: function( name, domain ) {
			var expirationDate = new Date();
			expirationDate.setTime( expirationDate.getTime() - 3600000 ); // One hour ago
			if( this._cleanupAllowed( domain ) && this._isOwnName( name ) ) this._killHostOnly( name );
			document.cookie = name + "=; expires=" + expirationDate.toUTCString() + "; path=/" + this._buildDomainStr( domain ) + this._buildSecurityStr();
			if( this._cookie_cache ) delete this._cookie_cache[name];
		},
		getCookieNameList: function () {
			var cookies = document.cookie.split( ';' );
			var return_data = [];
			for( var i = 0; i < cookies.length; i++ )
			{
				var cookie = cookies[i].trim();
				var separatorIndex = cookie.indexOf( '=' );
				if( separatorIndex === -1 )
				{
					continue; // Skip if the cookie is malformed (doesn't contain '=')
				}
				var name = cookie.substring( 0, separatorIndex );
				return_data.push( name );
			}
			return return_data;
		},
		// the names of the cookies of the page, with their copies
		_physicalNames: function() {
			return map_cookie_jar().map( function( p ) { return p[0]; } );
		}
	};
}

// before the first read, with this copy or the shield one
if( typeof MAP_Cookie.dropHostOnlyDuplicates === 'function' )
{
	MAP_Cookie.dropHostOnlyDuplicates();
}

// the state of the consent cookie of this page, kept when the script runs twice
var map_cookie_state = ( typeof map_cookie_state !== 'undefined' && map_cookie_state ) ? map_cookie_state : { on: false, phys: null, gpc: false, fixedGen: null, adopt: null, adopted: null, prevHead: false };

// the page configuration, when it is an object
function map_cookie_cfg()
{
	return ( typeof map_full_config !== 'undefined' && map_full_config && typeof map_full_config === 'object' ) ? map_full_config : null;
}

// the services of the preferences panel
function map_cookie_services()
{
	var out = [];

	try {
		if( typeof MAP === 'undefined' || !MAP || !MAP.settingsModal ) return out;

		MAP.settingsModal.querySelectorAll( '.map-user-preference-checkbox' ).forEach( function( elem ) {
			var id = elem.getAttribute( 'data-cookie-baseindex' );

			if( typeof id === 'string' && out.indexOf( id ) === -1 ) out.push( id );
		});
	}
	catch( e )
	{
		MapLogger.debug( e );
	}

	return out;
}

// the services of each Consent Mode without switches in the panel, with their keys: { vendor: { id: [ keys ] } }
function map_cookie_cm_no_switches()
{
	var out = {};

	try {
		if( typeof MAP === 'undefined' || !MAP || !MAP.consentModeServices ) return out;

		var c = map_cookie_cfg();
		var active = ( c && c.cookie_api_key_remote_id_map_active && typeof c.cookie_api_key_remote_id_map_active === 'object' ) ? c.cookie_api_key_remote_id_map_active : {};

		Object.keys( MAP.consentModeServices ).forEach( function( v ) {
			var rule = MAP.consentModeServices[ v ];

			if( map_optout_cmode_switches( v ) !== false || !rule || !rule.services ) return;

			Object.keys( rule.services ).forEach( function( api_key ) {
				var token = Object.prototype.hasOwnProperty.call( active, api_key ) ? map_optout_item_token( active[ api_key ] ) : '';

				if( token && Array.isArray( rule.services[ api_key ] ) )
				{
					out[ v ] = out[ v ] || {};
					out[ v ][ token.slice( 1 ) ] = rule.services[ api_key ].slice();
				}
			});
		});
	}
	catch( e )
	{
		MapLogger.debug( e );
	}

	return out;
}

// the context of the consent cookie at the time given
function map_cookie_ctx( now, extra )
{
	var st = map_cookie_state;
	var env = {
		now: now,
		host: ( typeof window !== 'undefined' && window.location && typeof window.location.hostname === 'string' ) ? window.location.hostname : '',
		shield: typeof MAP_JSCOOKIE_SHIELD !== 'undefined' && !!MAP_JSCOOKIE_SHIELD,
		gpc: st.gpc === true,
		services: map_cookie_services(),
		cmNoSwitches: map_cookie_cm_no_switches()
	};

	if( st.fixedGen ) env.fixedGen = st.fixedGen;
	if( st.adopt ) env.adopt = st.adopt;
	if( st.prevHead === true ) env.prevHead = true;
	if( extra ) Object.keys( extra ).forEach( function( k ) { env[ k ] = extra[ k ]; } );

	return map_consent_codec.ctxFromConfig( map_cookie_cfg(), env );
}

// map_c, map_t and the other cookies of the page, read again: every copy, merged
function map_cookie_read_state( ctx )
{
	var codec = map_consent_codec;
	var cookies = {}, cs = [], ts = [];

	map_cookie_jar().forEach( function( p ) {
		if( p[0] === 'map_c' ) { cs.push( p[1] ); return; }
		if( p[0] === 'map_t' ) { ts.push( p[1] ); return; }

		if( !Object.prototype.hasOwnProperty.call( cookies, p[0] ) ) cookies[ p[0] ] = p[1];
		else if( Array.isArray( cookies[ p[0] ] ) ) cookies[ p[0] ].push( p[1] );
		else cookies[ p[0] ] = [ cookies[ p[0] ], p[1] ];
	});

	var copies = cs.map( function( s ) { return codec.decodeC( s, ctx.now, ctx ); } );
	var c = copies.length ? copies[0] : null;
	var t = null;

	for( var i = 1; i < copies.length; i++ ) c = codec.mergeCopies( c, copies[i], ctx.now, ctx );

	ts.forEach( function( s, k ) {
		var d = codec.decodeT( s, ctx.now );

		t = k ? codec.mergeT( t, d, ctx.now ) : d;
	});

	return { obj: { c: c, t: t }, cookies: cookies, copies: copies, raw: cs.length > 0 || ts.length > 0 };
}

// the view of the consent cookie: name -> value
function map_cookie_view_values( names )
{
	var out = {};

	Object.keys( names ).forEach( function( n ) { out[ n ] = names[ n ].v; } );

	return out;
}

// one write of the consent cookie: the gesture, the import, the mirror, then map_c and map_t
function map_cookie_write( w, info )
{
	var st = map_cookie_state, phys = st.phys, codec = map_consent_codec;

	if( !phys || ( typeof phys._isUserAgentNoCookieSet === 'function' && phys._isUserAgentNoCookieSet() ) ) return null;

	try {
		var now = Date.now();
		var ctx = map_cookie_ctx( now, info && info.adopt ? { adopt: info.adopt } : null );
		var rd = map_cookie_read_state( ctx );
		var res = codec.facadeWrite( rd.obj, w, rd.cookies, ctx );
		var domains = ( info && info.domains ) ? info.domains : {};
		var days = ( info && info.days ) ? info.days : {};

		Object.keys( res.set ).forEach( function( n ) {
			var e = res.set[ n ];

			if( n === 'map_banner_variant' ) phys.set( n, e.v, days[ n ], domains[ n ] );
			else if( e.exp === null ) phys.set( n, e.v );
			else phys.setGMTString( n, e.v, new Date( e.exp ).toUTCString() );
		});

		res.del.forEach( function( n ) { phys.delete( n, Object.prototype.hasOwnProperty.call( domains, n ) ? domains[ n ] : undefined ); } );

		var scope = ctx.cookieDomain === true ? 'd' : 'h';

		if( res.c && !res.c.fail ) map_cookie_put( phys, 'map_c', codec.encodeC( res.c, scope ), codec.lifeC( res.c, now ) );

		if( res.t && !res.t.fail ) map_cookie_put( phys, 'map_t', codec.encodeT( res.t ), codec.lifeT( res.t, now ) );
		else if( !res.t && rd.obj.t ) phys.delete( 'map_t' );

		// the host-only copy goes after the merged one of the domain, never with the blocks of others
		if( ctx.cookieDomain === true && typeof phys._cleanupAllowed === 'function' && phys._cleanupAllowed() && typeof phys._killHostOnly === 'function' )
		{
			var g36 = map_cookie_gen36( ctx );
			var hostOnly = rd.copies.filter( function( o ) { return o && !o.fail && o.sec && o.sec.D === 'h'; } );

			if( hostOnly.length && !hostOnly.some( function( o ) { return ( o.blocks || [] ).some( function( b ) { return b.gen !== g36; } ); } ) )
			{
				phys._killHostOnly( 'map_c' );
				phys._killHostOnly( 'map_t' );
			}
		}

		// a privacy request cookie written again from here asks the server to renew it
		try {
			var usaNames = [ 'optout', 'wd', 'ex', 'limit', 'limit_wd', 'prof', 'prof_wd', 'refusal', 'reapply' ].map( function( k ) { return map_ccpa_name( k ); } );
			var usa = usaNames.some( function( n ) { return Object.prototype.hasOwnProperty.call( res.set, n ); } );

			// a requested write of one of these names starts the count again
			if( usa && ( w.sets || [] ).some( function( s ) { return s && usaNames.indexOf( s[0] ) !== -1 && Object.prototype.hasOwnProperty.call( res.set, s[0] ); } ) ) st.renewWrites = 0;

			if( usa && ( st.renewWrites || 0 ) < 12 )
			{
				st.renewWrites = ( st.renewWrites || 0 ) + 1;
				phys.delete( map_ccpa_name( 'renew' ) );

				if( typeof MAP !== 'undefined' && MAP && typeof MAP.renewOptOut === 'function' ) MAP.renewOptOut( false );
			}
		}
		catch( e )
		{
			MapLogger.debug( e );
		}

		map_cookie_forget();

		if( res.adopted !== undefined ) st.adopted = res.adopted;

		return res;
	}
	catch( e )
	{
		MapLogger.debug( e );
		return null;
	}
}

// the generation of the page in base 36, as the blocks of map_c carry it
function map_cookie_gen36( ctx )
{
	var g = map_consent_codec.normGen( ctx.gen );

	return g === '' ? '' : parseInt( g, 10 ).toString( 36 );
}

// the cached readings of the facade and of the physical layer go
function map_cookie_forget()
{
	var st = map_cookie_state;

	st.memo = null;

	[ st.facade, st.phys ].forEach( function( o ) {
		if( o && o._cookie_cache ) Object.keys( o._cookie_cache ).forEach( function( n ) { delete o._cookie_cache[ n ]; } );
	});
}

// the view of the page: the names of today rendered from map_c and map_t, and whether a write is pending
function map_cookie_view( open )
{
	var codec = map_consent_codec, ctx = map_cookie_ctx( Date.now() ), rd = map_cookie_read_state( ctx );

	if( !open ) return codec.facadeView( rd.obj, rd.cookies, ctx );

	// the writes of the gesture still open, applied dry on a copy
	var res = codec.facadeWrite( { c: rd.obj.c, t: rd.obj.t }, open, rd.cookies, ctx );
	var ck = {};

	Object.keys( rd.cookies ).forEach( function( n ) { if( res.del.indexOf( n ) === -1 ) ck[ n ] = rd.cookies[ n ]; } );
	Object.keys( res.set ).forEach( function( n ) { ck[ n ] = res.set[ n ].v; } );

	return codec.facadeView( { c: res.c, t: res.t }, ck, ctx );
}

// the write a handler rule asks on the view of now (export, signals, prune, reconcile), or null
function map_cookie_rule( which )
{
	try {
		var codec = map_consent_codec, ctx = map_cookie_ctx( Date.now() ), rd = map_cookie_read_state( ctx );
		var fv = codec.facadeView( rd.obj, rd.cookies, ctx ), vx = map_cookie_view_values( fv.names );

		if( which === 'export' ) return codec.exportSave( vx, ctx );
		if( which === 'signals' ) return codec.refusalSignalsSave( vx, ctx );
		if( which === 'prune' ) return codec.pruneExceptionsSave( vx, rd.cookies, ctx, fv.pending );
		if( which === 'reconcile' ) return codec.reconcileSave( vx, rd.cookies, ctx, fv.names );
	}
	catch( e )
	{
		MapLogger.debug( e );
	}

	return null;
}

// the facade over a physical MAP_Cookie: reads and writes go through map_c and map_t
function map_cookie_facade( phys )
{
	var st = map_cookie_state, open = null, own = Object.prototype.hasOwnProperty;
	var f = { _map_c: { v: 1 }, _cookie_cache: {} };

	var entry = function( name, value, days ) { return days === undefined ? [ name, value ] : [ name, value, days ]; };
	var queue = function( name, value, days, domain ) {
		var info = { domains: {}, days: {} };

		if( domain !== undefined && domain !== null ) info.domains[ name ] = domain;
		info.days[ name ] = days;

		if( open )
		{
			open.w.sets.push( entry( name, value, days ) );
			if( own.call( info.domains, name ) ) open.info.domains[ name ] = domain;
			open.info.days[ name ] = days;
			return;
		}

		map_cookie_write( { kind: 'plain', sets: [ entry( name, value, days ) ] }, info );
	};

	f.read = function( name ) {
		if( open ) {
			var ov = map_cookie_view( open.w ).names;

			return own.call( ov, name ) ? ov[ name ].v : null;
		}

		if( own.call( f._cookie_cache, name ) ) return f._cookie_cache[ name ];

		var text = map_cookie_text();

		if( !st.memo || st.memo.text !== text || st.memo.seen[ name ] ) st.memo = { text: text, names: map_cookie_view( null ).names, seen: {} };

		st.memo.seen[ name ] = true;

		var v = own.call( st.memo.names, name ) ? st.memo.names[ name ].v : null;

		f._cookie_cache[ name ] = v;

		return v;
	};

	f.exists = function( name ) {
		return f.read( name ) !== null;
	};

	f.set = function( name, value, days, domain ) {
		if( typeof phys._isUserAgentNoCookieSet === 'function' && phys._isUserAgentNoCookieSet() ) return null;

		queue( name, '' + value, days, domain );
	};

	f.setGMTString = function( name, value, GMTString, domain ) {
		if( typeof phys._isUserAgentNoCookieSet === 'function' && phys._isUserAgentNoCookieSet() ) return null;

		var t = Date.parse( GMTString );
		var days = isFinite( t ) ? ( t - Date.now() ) / 86400000 : -1;

		queue( name, '' + value, days > 0 ? days : -1, domain );
	};

	f.delete = function( name, domain ) {
		queue( name, '', -1, domain );
	};

	f.getCookieNameList = function() {
		var seen = {}, out = [];
		var add = function( n ) { if( !own.call( seen, n ) ) { seen[ n ] = 1; out.push( n ); } };

		map_cookie_jar().forEach( function( p ) { add( p[0] ); } );
		Object.keys( map_cookie_view( open ? open.w : null ).names ).forEach( add );

		return out;
	};

	f._physicalNames = function() {
		return map_cookie_jar().map( function( p ) { return p[0]; } );
	};

	f.pending = function() {
		var ctx = map_cookie_ctx( Date.now() ), rd = map_cookie_read_state( ctx );

		return map_consent_codec.traceOpen( rd.obj.c, rd.obj.t, ctx ) === true;
	};

	// the writes made by fn are one write of the kind given; a nested gesture joins the outer one
	f.gesture = function( kind, fn, opts ) {
		if( open ) return fn();

		var w = { kind: ( kind === 'whole' || kind === 'point' ) ? kind : 'plain', sets: [] };

		if( opts && own.call( opts, 'unlisted' ) ) w.unlisted = opts.unlisted;
		if( opts && opts.renew === true ) w.renew = true;

		open = { w: w, info: { domains: {}, days: {} } };

		try {
			return fn();
		}
		finally
		{
			var done = open;

			open = null;

			if( done.w.sets.length ) map_cookie_write( done.w, done.info );
		}
	};

	[ '_isUserAgentNoCookieSet', '_effectiveDomain', '_domainApplies', '_buildDomainStr', '_cleanupAllowed', '_isOwnName', '_buildSecurityStr', 'dropHostOnlyDuplicates', '_killHostOnly' ].forEach( function( m ) {
		f[ m ] = function() {
			var r = ( typeof phys[ m ] === 'function' ) ? phys[ m ].apply( phys, arguments ) : undefined;

			if( m === 'dropHostOnlyDuplicates' || m === '_killHostOnly' ) map_cookie_forget();

			return r;
		};
	});

	return f;
}

// the reading of a page left in a cache by an earlier version
function map_cookie_cached( phys )
{
	var st = map_cookie_state, own = Object.prototype.hasOwnProperty;
	var f = { _map_fg: st.fixedGen, _cookie_cache: {} };

	f.read = function( name ) {
		if( own.call( f._cookie_cache, name ) ) return f._cookie_cache[ name ];

		var ctx = map_cookie_ctx( Date.now() ), rd = map_cookie_read_state( ctx );
		var out = map_consent_codec.cachedView( map_cookie_cfg(), rd.obj, rd.cookies, ctx );
		var v = own.call( out, name ) ? ( Array.isArray( out[ name ] ) ? out[ name ][0] : out[ name ] ) : null;

		f._cookie_cache[ name ] = ( typeof v === 'string' ) ? v : null;

		return f._cookie_cache[ name ];
	};

	f.exists = function( name ) {
		return f.read( name ) !== null;
	};

	f.getCookieNameList = function() {
		var seen = {}, out = [];
		var add = function( n ) { if( !own.call( seen, n ) ) { seen[ n ] = 1; out.push( n ); } };
		var ctx = map_cookie_ctx( Date.now() ), rd = map_cookie_read_state( ctx );

		map_cookie_jar().forEach( function( p ) { add( p[0] ); } );
		Object.keys( map_consent_codec.cachedView( map_cookie_cfg(), rd.obj, rd.cookies, ctx ) ).forEach( add );

		return out;
	};

	f._physicalNames = function() {
		return map_cookie_jar().map( function( p ) { return p[0]; } );
	};

	[ 'set', 'setGMTString', 'delete', '_isUserAgentNoCookieSet', '_effectiveDomain', '_domainApplies', '_buildDomainStr', '_cleanupAllowed', '_isOwnName', '_buildSecurityStr', 'dropHostOnlyDuplicates', '_killHostOnly' ].forEach( function( m ) {
		f[ m ] = function() {
			var r = ( typeof phys[ m ] === 'function' ) ? phys[ m ].apply( phys, arguments ) : undefined;

			Object.keys( f._cookie_cache ).forEach( function( n ) { delete f._cookie_cache[ n ]; } );

			return r;
		};
	});

	return f;
}

// the physical object under the read-only view of the shield, or the object itself
function map_cookie_phys_of( o )
{
	return ( !!o && o._map_sv === true && !!o._map_phys ) ? o._map_phys : o;
}

// MAP_Cookie becomes the wrapper made by make, also over a shield that arrives later; never twice
function map_cookie_install( make )
{
	var mark = function( o ) { return !!o && ( !!o._map_c || !!o._map_fg ); };
	var wrap = function( o ) {
		if( !o || mark( o ) ) return o;

		o = map_cookie_phys_of( o );

		map_cookie_state.phys = o;

		if( o._cookie_cache ) Object.keys( o._cookie_cache ).forEach( function( n ) { delete o._cookie_cache[ n ]; } );

		var f = make( o );

		map_cookie_state.facade = f;
		map_cookie_state.memo = null;

		if( typeof window.CookieShield?.resetAcceptedAllCache === 'function' ) window.CookieShield.resetAcceptedAllCache();

		return f;
	};
	var current = wrap( window.MAP_Cookie );
	var desc = Object.getOwnPropertyDescriptor( window, 'MAP_Cookie' );

	if( desc && desc.configurable === false )
	{
		window.MAP_Cookie = current;
		return;
	}

	Object.defineProperty( window, 'MAP_Cookie', {
		configurable: true,
		enumerable: true,
		get: function() { return current; },
		set: function( v ) { current = wrap( v ); }
	});
}

// the conditions of the conversion of the stored refusal, when the page can decide it now: the zone known from map_t, or no geolocation
function map_cookie_adopt( t )
{
	try {
		var cfg = map_cookie_cfg();

		if( !cfg || typeof cfg.us_refusal_adopt_before !== 'number' || !( cfg.us_refusal_adopt_before > 0 ) ) return null;

		var geo = !!cfg.geo_enabled;
		var z = ( t && !t.fail && t.z ) ? t.z : null;

		if( geo && !z ) return null;

		var country = z && typeof z.country === 'string' ? z.country.toLowerCase() : '';
		var done = false;

		try {
			done = !!window.localStorage && window.localStorage.getItem( 'map_us_refusal_adopted' ) !== null;
		}
		catch( e ) {}

		return {
			before: cfg.us_refusal_adopt_before,
			law: cfg.us_refusal_adopt_request === true && map_refusal_keep_on(),
			reapplyOn: map_reapply_keep_on(),
			usNoblock: geo && country === 'us' && !!z && z.native === 'noblock' && ( !cfg.geo_sede_strong || !!( cfg.geo_force_optout && cfg.geo_force_optout[ z.country ] ) ),
			geoOut: geo && country !== 'us',
			done: done
		};
	}
	catch( e )
	{
		return null;
	}
}

// at the evaluation of the script: the mode of the page, the facade or the reading of a cached page, and the import
function map_cookie_activate()
{
	try {
		var codec = map_consent_codec, st = map_cookie_state, cfg = map_cookie_cfg();

		if( !codec || typeof MAP_Cookie === 'undefined' || !MAP_Cookie || MAP_Cookie._map_c || MAP_Cookie._map_fg ) return;

		var keys = !!cfg && ( Object.prototype.hasOwnProperty.call( cfg, 'consent_cookie_v' ) || Object.prototype.hasOwnProperty.call( cfg, 'consent_cookie_single' ) );

		// with the keys printed and off, map_c is not even read
		if( keys && !( cfg.consent_cookie_v === 1 && cfg.consent_cookie_single === true ) ) return;

		st.gpc = map_gpc_active() === true;
		st.phys = map_cookie_phys_of( MAP_Cookie );

		var ctx = map_cookie_ctx( Date.now() ), rd = map_cookie_read_state( ctx );
		var on = keys || codec.pageMode( cfg, rd.obj, ctx );

		if( !on )
		{
			var fg = codec.fixedGenOf( rd.obj.c, rd.cookies, cfg ? cfg.cookie_reset_timestamp : null, rd.obj.t );

			if( fg !== null && fg !== codec.normGen( ctx.gen ) )
			{
				st.fixedGen = fg;
				map_cookie_install( map_cookie_cached );
			}

			return;
		}

		st.on = true;
		// decided once on the view read at the head of the page
		st.prevHead = codec.prevImport( rd.obj.c, rd.cookies, ctx ).headD === true;
		map_cookie_install( map_cookie_facade );

		// the import comes before any other write of the page
		var own = rd.raw || map_cookie_jar().some( function( p ) { return MAP_Cookie._isOwnName( p[0] ); } );

		if( own )
		{
			var ad = map_cookie_adopt( rd.obj.t );

			map_cookie_write( { kind: 'plain', sets: [] }, ad ? { adopt: ad } : null );
		}
	}
	catch( e )
	{
		MapLogger.debug( e );
	}
}

// once per browser, the conversion of the stored refusal with the facade, recorded by its mark
function map_cookie_adopt_record()
{
	var st = map_cookie_state, key = 'map_us_refusal_adopted', store = null;

	try {
		try {
			store = window.localStorage;

			if( store && store.getItem( key ) !== null ) return false;
		}
		catch( e )
		{
			store = null;
		}

		if( st.adopted === null )
		{
			var cfg = map_cookie_cfg();

			if( !cfg || typeof cfg.us_refusal_adopt_before !== 'number' || !( cfg.us_refusal_adopt_before > 0 ) ) return false;
			if( MAP_SYS?.geo_enabled && !MAP_SYS.geo_resolved ) return false;

			var ad = {
				before: cfg.us_refusal_adopt_before,
				law: cfg.us_refusal_adopt_request === true && map_refusal_keep_on(),
				reapplyOn: map_reapply_keep_on(),
				usNoblock: map_us_noblock_visitor(),
				geoOut: !!MAP_SYS?.geo_enabled && map_geo_resolved_country() !== 'us',
				done: false
			};
			var ctx = map_cookie_ctx( Date.now(), { adopt: ad } );
			var rd = map_cookie_read_state( ctx );
			var dec = map_consent_codec.prevImport( rd.obj.c, rd.cookies, ctx ).adopted;

			if( dec === null ) return false;

			ad.decided = dec;
			map_cookie_write( { kind: 'plain', sets: [] }, { adopt: ad } );
		}

		if( st.adopted === null ) return false;

		var now = Math.floor( Date.now() / 1000 );

		try {
			if( store ) store.setItem( key, st.adopted === 'law' ? String( now ) : ( st.adopted === 'reapply' ? String( now ) + '.a' : '0' ) );
		}
		catch( e ) {}

		return st.adopted !== 'none';
	}
	catch( e )
	{
		MapLogger.debug( e );
		return false;
	}
}

// the decision of the head taken again on the view read now, once the zone is known
function map_cookie_prev_head_settle()
{
	var st = map_cookie_state;

	try {
		if( !map_cookie_on() ) return;

		var was = st.prevHead === true, ctx = map_cookie_ctx( Date.now() ), rd = map_cookie_read_state( ctx );

		st.prevHead = map_consent_codec.prevImport( rd.obj.c, rd.cookies, ctx ).headD === true;

		if( st.prevHead !== was ) map_cookie_forget();
	}
	catch( e )
	{
		MapLogger.debug( e );
	}
}

map_cookie_activate();

// true when the item is active for this visitor, false when not, null when unknown.
window.MAP_isKeyAccepted = function( api_key )
{
	try {

		var cfg = ( typeof map_full_config !== 'undefined' && map_full_config ) ? map_full_config : null;
		var key_map = cfg ? cfg.cookie_api_key_remote_id_map_active : null;

		if( typeof api_key !== 'string' || !/^[A-Za-z0-9_-]+$/.test( api_key ) ) return null;
		if( !key_map || typeof key_map !== 'object' || typeof key_map[ api_key ] !== 'string' ) return null;

		// an implicit consent that no longer holds grants nothing, under the opt-out only the exceptions
		var why = map_implicit_consent_void();
		var voided = !!why;

		if( !voided && MAP_Cookie.read( key_map[ api_key ] ) == '1' ) return true;

		if( why === 'optout' && map_optout_excepted( map_optout_item_token( key_map[ api_key ] ) ) ) return true;

		var postfix = cfg.cookie_reset_timestamp ? '_' + cfg.cookie_reset_timestamp : '';

		if( !voided && MAP_Cookie.read( 'map_accepted_all_cookie_policy' + postfix ) == '1' ) return true;

		if( api_key === 'google_analytics' &&
			Array.isArray( cfg.cookie_api_key_not_to_block ) &&
			cfg.cookie_api_key_not_to_block.includes( 'google_analytics' ) )
		{
			return true;
		}

		var $wrapper = document.querySelector( '.map_cookie_description_wrapper[data-cookie-api-key="' + api_key + '"]' );

		return !!( $wrapper && $wrapper.classList.contains( '_always_on' ) );
	}
	catch( error )
	{
		console.error( error );
		return null;
	}
};

var MAP =
{
	set: function( args )
	{
		try
		{
			if( this.initted )
			{
				MapLogger.debug( MAP_SYS.maplog + 'MAP already initted: exiting' );
				return;
			}

			var current_url = window.location.href;

			var isMatch = MAP_SYS.map_skip_regexp.some( function( rx ) {
				return rx.test( current_url );
			});

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'calling MAP set function' );

			if( typeof JSON.parse !== "function" )
			{
				console.error( MAP_SYS.maplog + 'Error: My Agile Privacy requires JSON.parse but your browser lacks this support' );
				return;
			}
			if( typeof args.settings !== 'object' )
			{
				this.settings = JSON.parse( args.settings );
			}
			else
			{
				this.settings = args.settings;
			}

			if( !!this?.settings?.plugin_version )
			{
				MAP_SYS.plugin_version = this?.settings?.plugin_version;
			}

			if( !!this?.settings?.parse_config_version_number )
			{
				MAP_SYS.parse_config_version_number = this?.settings?.parse_config_version_number;
			}

			if( !!this?.settings?.map_notify_title )
			{
				MAP_SYS.map_notify_title = this?.settings?.map_notify_title;
			}

			if( !!this?.settings?.map_first_layer_branded )
			{
				MAP_SYS.map_first_layer_branded = this?.settings?.map_first_layer_branded;
			}

			if( typeof map_full_config !== 'undefined' &&
				typeof map_full_config.frontend_regulation !== 'undefined'
			)
			{
				MAP_SYS.frontend_regulation = map_full_config.frontend_regulation;
			}

			if( typeof map_full_config !== 'undefined' &&
				typeof map_full_config.send_ga4_event_on_consent_change !== 'undefined'
			)
			{
				MAP_SYS.send_ga4_event_on_consent_change = map_full_config.send_ga4_event_on_consent_change;
			}

			if( typeof map_full_config !== 'undefined' &&
				typeof map_full_config.allow_js_fast_callback !== 'undefined'
			)
			{
				MAP_SYS.allow_js_fast_callback = map_full_config.allow_js_fast_callback;
			}

			if( typeof map_full_config !== 'undefined' &&
				typeof map_full_config.cookie_domain !== 'undefined'
			)
			{
				MAP_SYS.cookie_domain = map_full_config.cookie_domain;
			}

			if( typeof map_full_config !== 'undefined' &&
				typeof map_full_config.enforce_youtube_privacy_v2 !== 'undefined'
			)
			{
				MAP_SYS.enforce_youtube_privacy_v2 = map_full_config.enforce_youtube_privacy_v2;
			}

			//copy geo config from map_full_config into MAP_SYS
			if( typeof map_full_config !== 'undefined' && map_full_config.geo_enabled )
			{
				MAP_SYS.geo_enabled     = true;
				MAP_SYS.geo_sede_strong = !! map_full_config.geo_sede_strong;
				MAP_SYS.geo_force_optout = ( map_full_config.geo_force_optout && typeof map_full_config.geo_force_optout === 'object' )
					? map_full_config.geo_force_optout
					: {};
				MapLogger.log( 'MAP-GEO', 'config copied into MAP_SYS', {
					geo_enabled     : MAP_SYS.geo_enabled,
					geo_sede_strong : MAP_SYS.geo_sede_strong,
					geo_force_optout: MAP_SYS.geo_force_optout
				} );
			}
			else
			{
				MapLogger.log( 'MAP-GEO', 'geo disabled in config (map_full_config.geo_enabled falsy) - skipping geo init' );
			}

			if( typeof CookieShield !== 'undefined' &&
				CookieShield
			)
			{
				MAP_SYS.cookie_shield_version = CookieShield.getVersion();
			}

			if( ( !!this?.settings?.scan_mode &&
				this.settings.scan_mode == 'learning_mode' ) ||
				( !!this?.settings?.verbose_remote_log &&
				this.settings.verbose_remote_log )
			)
			{
				MAP_SYS.map_debug = true;
			}

			if( !( typeof MAP_JSCOOKIE_SHIELD !== 'undefined' && MAP_JSCOOKIE_SHIELD ) && !MAP_SYS.reset_postfix_applied )
			{
				var map_set_postfix = map_reset_postfix( this.settings );
				map_apply_reset_postfix( map_set_postfix === null ? '' : map_set_postfix );
				if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'MAP_POSTFIX=' + MAP_POSTFIX );
			}

			if( MAP_SYS?.map_debug && !!this?.settings.cookie_reset_timestamp &&
				this.settings.cookie_reset_timestamp )
			{
				MapLogger.debug( MAP_SYS.maplog + 'using alt_accepted_all_cookie_name=' + MAP_ACCEPTED_ALL_COOKIE_NAME );
				MapLogger.debug( MAP_SYS.maplog + 'using alt_accepted_something_cookie_name=' + MAP_ACCEPTED_SOMETHING_COOKIE_NAME );
				MapLogger.debug( MAP_SYS.maplog + 'using alt_user_uuid_cookie_name=' + MAP_USER_UUID );
				MapLogger.debug( MAP_SYS.maplog + 'using alt_last_consent_modify_date_cookie_name=' + MAP_LAST_CONSENT_MODIFY_DATE );
			}

			this.blocked_friendly_name_string = null;

			this.blocked_content_notification_shown = false;

			this.bar_open = false;

			this.bar_blocked = false;

			this.hidden_help_return = null;

			this.settings_return = null;

			this.settings = args.settings;

			this.bar_elm = document.querySelector( this.settings.notify_div_id );
			this.showagain_elm = document.querySelector( "#" + this.settings.showagain_div_id );
			this.settingsModal = document.querySelector( '#mapSettingsPopup' );
			this.setupSettingsDialog();
			this.blocked_content_notification = document.querySelector( '#map-blocked-content-notification-area' );

			if( this.blocked_content_notification )
			{
				this.map_blocked_elems_desc = this.blocked_content_notification.querySelector('.map_blocked_elems_desc');
			}

			this.map_notification_message = this.bar_elm.querySelector( '.map_notification-message' );

			/* buttons */
			this.accept_button = this.bar_elm.querySelector( '.map-accept-button' );
			this.reject_button = this.bar_elm.querySelectorAll( '.map-reject-button' );
			this.customize_button = this.bar_elm.querySelector( '.map-customize-button' );
			this.show_consent_elems = document.querySelectorAll( '.showConsent, .showConsentAgain' );

			MAP_SYS.map_accept_all_button = this.accept_button;
			MAP_SYS.map_reject_all_button = this.reject_button[0];

			if( MAP_SYS?.map_debug )
			{
				MapLogger.groupCollapsed( MAP_SYS.maplog + 'settings:' );
				MapLogger.debug( this.settings );
				MapLogger.groupEnd();
			}

			if( typeof MAP_Cookie.dropHostOnlyDuplicates === 'function' ) MAP_Cookie.dropHostOnlyDuplicates();

			// before any record of a choice: the browser privacy code has one name only
			this.migrateUserUuid();

			this.reconcileImplicitConsent();
			this.adoptStoredRefusal();
			this.updateSignalConflict();

			// consent records are kept only alongside a choice; the browser privacy code also with a privacy request
			try {
				if( typeof MAP_Cookie.delete === 'function' &&
					!MAP_Cookie.exists( MAP_ACCEPTED_ALL_COOKIE_NAME ) &&
					!MAP_Cookie.exists( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) )
				{
					if( MAP_Cookie.exists( MAP_USER_UUID ) && !this.userUuidKept() ) MAP_Cookie.delete( MAP_USER_UUID );
					if( MAP_Cookie.exists( MAP_LAST_CONSENT_MODIFY_DATE ) ) MAP_Cookie.delete( MAP_LAST_CONSENT_MODIFY_DATE );
				}
			}
			catch( e )
			{
				MapLogger.debug( e );
			}

			if( !this.isSplitPreview() && this.optoutRenewDue() ) this.renewOptOut( false );

			this.retrieveLastConsentDate();
			this.retrieveLastConsentUUID();
			this.loadDependencies();
			this.toggleBar();
			this.createInlineNotify();
			this.attachEvents();

			// Needs the bar references and the button handlers, both set up above.
			if( MAP_SYS.geo_enabled )
			{
				MAP.mapGeoInit();
			}

			this.initted = true;

			this.optimizeMobile();

			//for preserving scope
			var that = this;

			window.addEventListener( 'resize', function() {
				that.optimizeMobile();
			});

			//late stylesheets and fonts change the button widths without a resize
			if( typeof ResizeObserver !== 'undefined' )
			{
				var last_bar_width = -1;
				var bar_frame = null;

				new ResizeObserver( function() {
					if( bar_frame ) return;

					//resizing the observed bar inside the callback loops in WebKit
					bar_frame = window.requestAnimationFrame( function() {
						bar_frame = null;

						if( that.bar_open && !that.isBarRendered() )
						{
							that.markBarHiddenByOthers();
							return;
						}

						if( that.bar_open && that.bar_elm.offsetWidth != last_bar_width )
						{
							last_bar_width = that.bar_elm.offsetWidth;
							that.layoutConsentButtons();
							that.capNotificationMessage();
						}
					});
				}).observe( this.bar_elm );
			}

			if( document.fonts && document.fonts.ready )
			{
				document.fonts.ready.then( function() {
					if( that.bar_open )
					{
						that.layoutConsentButtons();
						that.capNotificationMessage();
					}
				});
			}

			if( this.map_notification_message )
			{
				this.map_notification_message.addEventListener( 'scroll', function() {
					that.updateMessageScrollState();
				}, { passive: true } );

				//text written into the banner after it opened
				if( typeof MutationObserver !== 'undefined' )
				{
					new MutationObserver( function() {
						if( that.bar_open ) that.capNotificationMessage();
					}).observe( this.map_notification_message, { childList: true, subtree: true, characterData: true } );
				}
			}

			document.body.addEventListener( 'MAP_SHIELD_CONTENT_BLOCKED', function() {
				that.createInlineNotify();
			});

			this.setupTabs();
			this.setupIabTCF();
			this.iabSetAcceptAllSkips();
			this.syncUsSensitiveNote();
			this.syncIabOptOutLock();
			this.updateSomeConsentGivenStatus();

			this.usabilityEvents();

		}
		catch( error )
		{
			console.error( error );
		}
	},

    //normalize spaces for safe comparisons
    normalizeCssValue: function( value )
    {
        value = (value === undefined || value === null) ? '' : (value + '');
        return value.replace(/\s+/g, ' ').trim();
    },

    //create a hidden test node for computed style checks
    createCssTestNode: function( testClassName )
    {
        var el = document.createElement('div');
        el.className = testClassName;

        //keep it out of view and out of layout impact
        el.style.position = 'absolute';
        el.style.left = '-99999px';
        el.style.top = '-99999px';
        el.style.width = '1px';
        el.style.height = '1px';
        el.style.overflow = 'hidden';
        el.style.visibility = 'hidden';

        return el;
    },

    //check if a css rule is active by reading computed style
    isCssSignatureActive: function( testClassName, testProperty, expectedValue )
    {
        try
        {
            if (!document.body) return false;
            if (!testClassName || !testProperty) return false;

            var el = this.createCssTestNode(testClassName);
            document.body.appendChild(el);

            var computed = window.getComputedStyle ? window.getComputedStyle( el, null ) : null;
            var value = '';

            if( computed )
            {
                //supports normal properties and CSS variables
                value = computed.getPropertyValue( testProperty );
            } else if( el.currentStyle )
            {
                //old IE fallback (not really needed in modern env, but harmless)
                value = el.currentStyle[testProperty];
            }

            document.body.removeChild(el);

            value = this.normalizeCssValue(value);
            expectedValue = this.normalizeCssValue(expectedValue);

            return (value === expectedValue);
        }
        catch( error )
        {
            console.error( error );
            return false;
        }
    },

    //inject css async (via <link>) only if signature is not active yet; callback(isActiveBeforeLoad, isLoadedNow)
    injectCssBySignature: function( options, callback )
    {
		//for preserving scope
		var that = this;

        try {
            options = options || {};
            var src = options.src || '';
            var signatureClass = options.signatureClass || '';
            var signatureProperty = options.signatureProperty || '';
            var signatureValue = options.signatureValue || '';

            if( !src ) return;

            //if signature is already active, skip loading
            var active = this.isCssSignatureActive( signatureClass, signatureProperty, signatureValue );
            if( active )
            {
                if (MAP_SYS && MAP_SYS.map_debug)
                {
                    MapLogger.debug( MAP_SYS.maplog + 'css signature already active, skip load src=' + src);
                }

                if( callback ) callback( true, false );
                return;
            }

            if( MAP_SYS && MAP_SYS.map_debug )
            {
                MapLogger.debug( MAP_SYS.maplog + 'injectCssBySignature src=' + src) ;
            }

            var link = document.createElement('link');
            link.rel = 'stylesheet';
            link.type = 'text/css';
            link.href = src;

            link.onload = function() {
                //double-check after load
                var activeAfter = that.isCssSignatureActive( signatureClass, signatureProperty, signatureValue );

                if( MAP_SYS && MAP_SYS.map_debug )
                {
                    MapLogger.debug( MAP_SYS.maplog + 'loaded css src=' + src + ' signatureActive=' + activeAfter );
                }

                MAP_SYS.dependencies.push( src );

                if( callback ) callback( false, true );
            };

            link.onerror = function() {
                if (MAP_SYS && MAP_SYS.map_debug)
                {
                    MapLogger.debug( MAP_SYS.maplog + 'error loading css src=' + src );
                }

                if( callback ) callback( false, false );
            };

            (document.head || document.getElementsByTagName('head')[0]).appendChild(link);
        }
        catch( error )
        {
            console.error( error );
        }
    },

	//extract filename and map it to a signature class
	getCssSignatureClassFromUrl: function(url)
	{
	    try {
	        if (!url) return '';

	        //remove query string/hash
	        var cleanUrl = (url + '').split('#')[0].split('?')[0];

	        //extract file name
	        var parts = cleanUrl.split('/');
	        var fileName = parts.length ? parts[parts.length - 1] : '';

	        //derive a class from filename: map-css-signature-<name>
	        fileName = fileName.replace(/\.min\.css$/i, '').replace(/\.css$/i, '');
	        fileName = fileName.toLowerCase().replace(/[^a-z0-9\-]+/g, '-');
	        return 'map-css-signature-' + fileName;
	    }
	    catch( error )
	    {
	        console.error( error );
	        return '';
	    }
	},

	//inject code async
	injectCode: function( src=null, callback=null )
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function injectCode src=' + src );

			if( src )
			{
				const script = document.createElement( 'script' );
				script.async = true;
				script.src = src;
				script.onload = function() {

					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'loaded script src=' + src );

					if( callback )
					{
						callback();
					}
				};

				//fallback for missing document.body
				( document.body || document.head ).appendChild( script );
			}
		}
		catch( error )
		{
			console.error( error );
		}
	},
	//load frontend css (by signature check)
	loadFrontendCss: function()
	{
	    //for preserving scope
	    var that = this;

	    try
	    {
	        if( MAP_SYS && MAP_SYS.map_debug )
	        {
	            MapLogger.debug( MAP_SYS.maplog + 'internal function loadFrontendCss' );
	        }

	        if( typeof map_full_config === 'undefined' || !map_full_config) return;
	        if( !map_full_config.frontend_css || !map_full_config.frontend_css.length ) return;

	        for( var i = 0; i < map_full_config.frontend_css.length; i++ )
	        {
	            var src = map_full_config.frontend_css[i];
	            var signatureClass = that.getCssSignatureClassFromUrl( src );

	            if( !signatureClass ) continue;

	            that.injectCssBySignature({
	                src: src,
	                signatureClass: signatureClass,
	                signatureProperty: 'display',
	                signatureValue: 'none'
	            }, function( isActiveBeforeLoad, isLoadedNow )
	            {
	                if( MAP_SYS && MAP_SYS.map_debug )
	                {
	                    MapLogger.debug(
	                        MAP_SYS.maplog +
	                        'css result alreadyActive=' + isActiveBeforeLoad +
	                        ' loadedNow=' + isLoadedNow
	                    );
	                }
	            });
	        }
	    }
	    catch( error )
	    {
	        console.error(error);
	    }
	},

	//load dependencies
	loadDependencies: function()
	{
		//for preserving scope
		var that = this;

		setTimeout(function(){

			that.loadFrontendCss();

		}, 500 );

		try {

			var something_to_do = false;

			//an async script with the same address already in the page, possibly still loading
			var alreadyInPage = function( url ) {
				try {
					var href = new URL( url, document.baseURI ).href;

					return Array.prototype.some.call( document.getElementsByTagName( 'script' ), function( s ) {
						return s.async && s.src === href && ( !s.type || /javascript/i.test( s.type ) );
					} );
				}
				catch( e )
				{
					return false;
				}
			};

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function loadDependencies' );

			//js shield
			if( !( typeof MAP_JSCOOKIE_SHIELD !== 'undefined' && MAP_JSCOOKIE_SHIELD ) &&
				typeof map_full_config !== 'undefined' && typeof map_full_config?.js_shield_url !== 'undefined' && map_full_config?.js_shield_url &&
				!alreadyInPage( map_full_config.js_shield_url ) )
			{
				that.injectCode( map_full_config?.js_shield_url, function() {
				} );

				something_to_do = true;
				MAP_SYS.dependencies.push( map_full_config?.js_shield_url );
			}

			//IabTCF
			if( typeof map_full_config !== 'undefined' && typeof map_full_config?.load_iab_tcf !== 'undefined' && map_full_config?.load_iab_tcf &&
				typeof map_full_config?.iab_tcf_script_url !== 'undefined' &&
				typeof window?.initMyAgilePrivacyIabTCF === 'undefined' &&
				!alreadyInPage( map_full_config.iab_tcf_script_url ) )
			{
				that.injectCode( map_full_config?.iab_tcf_script_url, function() {
				} );

				something_to_do = true;
				MAP_SYS.dependencies.push( map_full_config?.iab_tcf_script_url );
			}

			if( something_to_do )
			{
				if( MAP_SYS?.map_debug )
				{
					MapLogger.groupCollapsed( MAP_SYS.maplog + ' tried to load the following dependencies:' );
					MapLogger.log( MAP_SYS.dependencies );
				}
			}
			else
			{
				if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + ' no dependencies to load.' );
			}

			MapLogger.groupEnd();

		}
		catch( error )
		{
			console.error( error );
		}
	},

	/**
	 * Return the full Google Consent Mode state object, or null when there is none.
	 */
	getFullGoogleConsentStatus: function()
	{
	    try {
	        if( !MAP_SYS?.cmode_v2 )
	        {
	            return null;
	        }

	        // 1. In-memory state (covers both native and gtm after init)
	        if( MAP_SYS?.current_gconsent &&
	            typeof MAP_SYS.current_gconsent === 'object' )
	        {
	            var hasKeys = false;
	            for( var k in MAP_SYS.current_gconsent )
	            {
	                if( Object.prototype.hasOwnProperty.call( MAP_SYS.current_gconsent, k ) )
	                {
	                    hasKeys = true;
	                    break;
	                }
	            }
	            if( hasKeys )
	            {
	                return { ...MAP_SYS.current_gconsent };
	            }
	        }

	        // 2. Stored cookie (returning visitor whose cookie has not been parsed yet)
	        if( typeof this.exportGoogleConsentObjectFromCookie === 'function' )
	        {
	            var fromCookie = this.exportGoogleConsentObjectFromCookie();
	            if( fromCookie ) return fromCookie;
	        }

	        // 3. Configured default, when there is one
	        if( typeof map_full_config !== 'undefined' &&
	            map_full_config?.cmode_v2_default_consent_obj )
	        {
	            return { ...map_full_config.cmode_v2_default_consent_obj };
	        }

	        return null;
	    }
	    catch( error )
	    {
	        console.error( error );
	        return null;
	    }
	},

	//get consent status for consent mode (Clarity)
	getClarityConsentStatus: function( key )
	{
		try {
			return MAP_SYS?.current_cconsent[ key ];
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//get consent status for consent mode (Microsoft)
	getMicrosoftConsentStatus: function( key )
	{
		try {
			return MAP_SYS?.current_mconsent[ key ];
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//get consent status for consent mode (Google)
	getGoogleConsentStatus: function( key )
	{
		try {
			return MAP_SYS?.current_gconsent[ key ];
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//f for updating given consent (Clarity)
	updateClarityConsent: function( key, value, updateStatusCookie = false, isRestore = false )
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.clarity_cmode )
			{
				var currentCConsent = {...MAP_SYS?.current_cconsent};
				currentCConsent[key] = value;
				MAP_SYS.current_cconsent = currentCConsent;

				// Map keys: remove "clarity_" prefix and replace "_storage" with "_Storage"
				var to_send_consent = Object.fromEntries(
				  Object.entries(currentCConsent).map(([key, value]) => {
				    // Remove "clarity_" prefix if present
				    var newKey = key.startsWith('clarity_') ? key.slice('clarity_'.length) : key;
				    // Replace all occurrences of "_storage" with "_Storage"
				    newKey = newKey.replace(/_storage/g, '_Storage');
				    return [newKey, value];
				  })
				);

				//MapLogger.log( to_send_consent );

				if( typeof window.clarity !== 'undefined' )
				{
					window.clarity( 'consentv2', {
					  source: MAP_SYS.clarity_cmp_id,
					  ...to_send_consent
					});
				}

				if( updateStatusCookie )
				{
					that.saveClarityConsentStatusToCookie( MAP_SYS?.current_cconsent );
				}

				if( !isRestore ) that.updateLastConsentRecords();

				return true;
			}

			return false;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//f for updating given consent (Microsoft)
	updateMicrosoftConsent: function( key, value, updateStatusCookie = false, isRestore = false )
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.microsoft_cmode )
			{
				var newConsent = {};
				let key_fixed = key.startsWith( 'microsoft_' ) ? key.slice( 'microsoft_'.length ) : key;
				newConsent[ key_fixed ] = value;

				if( typeof window.uetq !== 'undefined' )
				{
					window.uetq.push( 'consent', 'update', newConsent );
				}

				var currentMConsent = {...MAP_SYS?.current_mconsent};
				currentMConsent[key] = value;
				MAP_SYS.current_mconsent = currentMConsent;

				if( updateStatusCookie )
				{
					that.saveMicrosoftConsentStatusToCookie( MAP_SYS?.current_mconsent );
				}

				if( !isRestore ) that.updateLastConsentRecords();

				return true;
			}

			return false;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//f. for consent events dispatch (GA4 and custom global event)
	dispatchConsentEvents: function( eventLabel, dataKey, value )
	{
		try {
			// Validate eventLabel (required)
			if( !eventLabel )
			{
				if( MAP_SYS?.map_debug )
				{
					MapLogger.debug( MAP_SYS.maplog + 'dispatchConsentEvents - Missing eventLabel' );
				}
				return;
			}

			if( MAP_SYS?.map_debug )
			{
				MapLogger.debug( MAP_SYS.maplog + 'dispatchConsentEvents - Event name: ' + eventLabel + (value || '') );
				MapLogger.debug( MAP_SYS.maplog + 'dispatchConsentEvents - Data key: ' + dataKey );
				MapLogger.debug( MAP_SYS.maplog + 'dispatchConsentEvents - Value: ' + value );
				if( dataKey && value )
				{
					MapLogger.debug( MAP_SYS.maplog + 'dispatchConsentEvents - Payload: ' + JSON.stringify({[dataKey]: value}) );
				}
			}

			// Prepare event detail/payload only if both dataKey and value are present
			var eventDetail = {};

			if( dataKey && value )
			{
				eventDetail = { [dataKey]: value };
			}

			// Send custom global event
			window.dispatchEvent( new CustomEvent( eventLabel + (value || ''), {
				detail: eventDetail
			} ) );

			if( MAP_SYS?.send_ga4_event_on_consent_change )
			{
				if( typeof window.gtag === 'function' && window.gtag )
				{
					// Send GA4 event
					gtag( 'event', eventLabel + (value || ''), eventDetail );
				}
			}
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//f for updating given consent by key / value (Google)
	updateGoogleConsentbyKeyValue: function( key, value, updateStatusCookie = false)
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.cmode_v2 )
			{
				if( MAP_SYS?.cmode_v2_implementation_type === 'native' )
				{
					var newConsent = {};
					newConsent[key] = value;

					if( typeof gtag === 'function' )
					{
						gtag( 'consent', 'update', newConsent );
					}
					else
					{
						MapLogger.warn( MAP_SYS.maplog + 'consent update LOST: gtag unavailable', newConsent );
					}

					//Dispatch events
					that.dispatchConsentEvents( 'myagileprivacy_gcmode_consent_', key + '_status', value );
				}

				if( MAP_SYS?.cmode_v2_implementation_type === 'gtm' )
				{
					var newConsent = {};
					newConsent[key] = value;

					//guard over empty array
					if( typeof window.gTagManagerConsentListeners !== 'undefined' &&
						Array.isArray( window.gTagManagerConsentListeners ) &&
						window.gTagManagerConsentListeners.length > 0 )
					{
						window.gTagManagerConsentListeners.forEach( ( callback ) => {
							callback( newConsent );
						});
					}
					else if( typeof gtag === 'function' )
					{
						//fallback
						gtag( 'consent', 'update', newConsent );
					}

					//Dispatch events
					that.dispatchConsentEvents( 'myagileprivacy_gcmode_consent_', key + '_status', value );
				}

				var currentGConsent = {...MAP_SYS?.current_gconsent};
				currentGConsent[key] = value;
				MAP_SYS.current_gconsent = currentGConsent;

				if( updateStatusCookie )
				{
					that.saveGoogleConsentStatusToCookie( MAP_SYS?.current_gconsent );
				}

				that.updateLastConsentRecords();

				return true;
			}

			return false;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//f for updating several given consents at once (Google)
	updateGoogleConsentbyKeyValues: function( newConsent, updateStatusCookie = false, unrecorded = false )
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.cmode_v2 && newConsent && typeof newConsent === 'object' && Object.keys( newConsent ).length > 0 )
			{
				var dispatchEvents = false;

				if( MAP_SYS?.cmode_v2_implementation_type === 'native' )
				{
					if( typeof gtag === 'function' )
					{
						gtag( 'consent', 'update', newConsent );
					}
					else
					{
						MapLogger.warn( MAP_SYS.maplog + 'consent update LOST: gtag unavailable', newConsent );
					}

					dispatchEvents = true;
				}

				if( MAP_SYS?.cmode_v2_implementation_type === 'gtm' )
				{
					//guard over empty array
					if( typeof window.gTagManagerConsentListeners !== 'undefined' &&
						Array.isArray( window.gTagManagerConsentListeners ) &&
						window.gTagManagerConsentListeners.length > 0 )
					{
						window.gTagManagerConsentListeners.forEach( ( callback ) => {
							callback( newConsent );
						});
					}
					else if( typeof gtag === 'function' )
					{
						//fallback
						gtag( 'consent', 'update', newConsent );
					}

					dispatchEvents = true;
				}

				var currentGConsent = {...MAP_SYS?.current_gconsent};

				Object.keys( newConsent ).forEach( function( key ) {

					currentGConsent[key] = newConsent[key];

					//Dispatch events
					if( dispatchEvents )
					{
						that.dispatchConsentEvents( 'myagileprivacy_gcmode_consent_', key + '_status', newConsent[key] );
					}
				});

				MAP_SYS.current_gconsent = currentGConsent;

				if( updateStatusCookie )
				{
					that.saveGoogleConsentStatusToCookie( MAP_SYS?.current_gconsent );
				}

				// a change that is not the visitor's choice leaves the consent records as they are
				if( unrecorded !== true ) that.updateLastConsentRecords();

				return true;
			}

			return false;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//f for updating given consent by full object (Google)
	updateGoogleConsentbyObj: function( newConsent, updateStatusCookie = false, isRestore = false )
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.cmode_v2 )
			{
				if( MAP_SYS?.cmode_v2_implementation_type === 'native' )
				{
					if( typeof gtag === 'function' )
					{
						gtag( 'consent', 'update', newConsent );
					}
					else
					{
						MapLogger.warn( MAP_SYS.maplog + 'consent update LOST: gtag unavailable', newConsent );
					}
				}

				if( MAP_SYS?.cmode_v2_implementation_type === 'gtm' )
				{
					//guard over empty array
					if( typeof window.gTagManagerConsentListeners !== 'undefined' &&
						Array.isArray( window.gTagManagerConsentListeners ) &&
						window.gTagManagerConsentListeners.length > 0 )
					{
						window.gTagManagerConsentListeners.forEach( ( callback ) => {
							callback( newConsent );
						});
					}
					else if( typeof gtag === 'function' )
					{
						//fallback
						gtag( 'consent', 'update', newConsent );
					}
				}

				MAP_SYS.current_gconsent = newConsent;

				if( updateStatusCookie )
				{
					that.saveGoogleConsentStatusToCookie( MAP_SYS?.current_gconsent );
				}

				if( !isRestore ) that.updateLastConsentRecords();

				return true;
			}

			return false;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//from cookie value to object (Clarity)
	parseClarityConsentStatus: function( consentStatusValue )
	{
		return this.parseGoogleConsentStatus( consentStatusValue );
	},


	//from cookie value to object (Microsoft)
	parseMicrosoftConsentStatus: function( consentStatusValue )
	{
		return this.parseGoogleConsentStatus( consentStatusValue );
	},

	//from cookie value to object (Google)
	parseGoogleConsentStatus: function( consentStatusValue )
	{
		try {

			// Split the encoded string into individual key-value pairs
			var keyValuePairs = consentStatusValue.split('|');

			// Create an empty object to store the decoded values
			var decodedObject = {};

			// Iterate over the key-value pairs
			keyValuePairs.forEach( function( pair ) {
				// Split each pair into key and value
				var parts = pair.split(':');

				// Extract key and convert value to boolean
				var key = parts[0];
				var value = ( parts[1] === 'true' ) ? 'granted' : 'denied';

				decodedObject[key] = value;
			});

			return decodedObject;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//from consent object to cookie (Clarity)
	saveClarityConsentStatusToCookie : function( consentObject )
	{
		try {

			// Convert object values to a string
			var encodedString = Object.keys( consentObject )
				.map(function( key ) {
				return key + ':' + ( consentObject[key] === 'granted' );
				})
				.join('|');


			MAP_Cookie.set( MAP_CLARITY_CONSENT_STATUS, encodedString, MAP_SYS.map_cookie_expire );

			return true;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//from consent object to cookie (Microsoft)
	saveMicrosoftConsentStatusToCookie : function( consentObject )
	{
		try {

			// Convert object values to a string
			var encodedString = Object.keys( consentObject )
				.map(function( key ) {
				return key + ':' + ( consentObject[key] === 'granted' );
				})
				.join('|');


			MAP_Cookie.set( MAP_MICROSOFT_CONSENT_STATUS, encodedString, MAP_SYS.map_cookie_expire );

			return true;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//from consent object to cookie (Google)
	saveGoogleConsentStatusToCookie : function( consentObject )
	{
		try {

			// Convert object values to a string
			var encodedString = Object.keys( consentObject )
				.map(function( key ) {
				return key + ':' + ( consentObject[key] === 'granted' );
				})
				.join('|');


			MAP_Cookie.set( MAP_CONSENT_STATUS, encodedString, MAP_SYS.map_cookie_expire );

			return true;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//for google tag manager cookie parsing (gtm)
	exportGoogleConsentObjectFromCookie: function()
	{
		//for preserving scope
		var that = this;

		try {

			var saved = map_cookie_on() ? map_cookie_rule( 'export' ) : null;

			if( saved && map_cookie_write( saved, null ) ) return that.parseGoogleConsentStatus( saved.sets[0][1] );

			var cookieValue = MAP_Cookie.read( MAP_CONSENT_STATUS );

			// only alongside a choice that still holds
			if( cookieValue && map_stored_choice_holds() )
			{
				var this_gconsent = map_refusal_safe( that.parseGoogleConsentStatus( cookieValue ) );

				return this_gconsent;
			}

			return null;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//set initial consent from google tag manager (gtm)
	setFromGoogleTagManagerInitialConsent: function( gconsent )
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function setFromGoogleTagManagerInitialConsent' );

			if( gconsent )
			{
				//save starting consent
				MAP_SYS.starting_gconsent = {...gconsent};
				MAP_SYS.current_gconsent = {...gconsent};

				that.saveGoogleConsentStatusToCookie( gconsent );

				//init only status, not events
				that.userPreferenceInit( true );
			}

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//consent listener for google tag manager (gtm)
	googleTagManagerConsentListener: function( callback )
	{
		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function googleTagManagerConsentListener' );

    		window.gTagManagerConsentListeners = window.gTagManagerConsentListeners || [];
        	window.gTagManagerConsentListeners.push( callback );

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//init data for Google consent mode
	setupConsentModeV2 : function()
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function setupConsentModeV2' );

			if( typeof map_full_config === 'undefined' )
			{
				return false;
			}

			MAP_SYS.cmode_v2 = map_full_config?.enable_cmode_v2;
			MAP_SYS.cmode_v2_implementation_type = map_full_config?.cmode_v2_implementation_type;
			MAP_SYS.cmode_v2_forced_off_ga4_advanced = map_full_config?.cmode_v2_forced_off_ga4_advanced;
			MAP_SYS.cmode_v2_js_on_error = map_full_config?.cmode_v2_js_on_error;

			if( MAP_SYS.cmode_v2 && MAP_SYS.cmode_v2_implementation_type == 'gtm' )
			{
				if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting default value for consent mode (gtm)' );

				var cookieValue = MAP_Cookie.read( MAP_CONSENT_STATUS );

				if( cookieValue && map_stored_choice_holds() )
				{
					var this_gconsent = that.maskedStoredConsent( 'google', cookieValue );
					//setting initial current_gconsent value (deep copy using spread operator)
					MAP_SYS.current_gconsent = {...this_gconsent};
				}
			}

			if( MAP_SYS.cmode_v2 && MAP_SYS.cmode_v2_implementation_type == 'native' )
			{
				var map_early_gcmode = ( typeof map_full_config.early_gcmode !== 'undefined' && map_full_config.early_gcmode );
				var map_early_ready = ( typeof early_starting_gconsent !== 'undefined' && early_starting_gconsent );

				if( map_early_gcmode && map_early_ready )
				{
					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting default value for consent mode (native) via early consent' );

					//save starting consent
					MAP_SYS.starting_gconsent = window.early_starting_gconsent;

					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting default consent (native)' );

					//setting initial current_gconsent value (deep copy using spread operator)
					MAP_SYS.current_gconsent = { ...MAP_SYS.starting_gconsent };

					MAP_SYS.early_gcmode = true;
				}
				else
				{
					// no default was sent before this script
					if( map_early_gcmode )
					{
						window.dataLayer = window.dataLayer || [];
						if( typeof window.gtag !== 'function' ) window.gtag = function(){ window.dataLayer.push( arguments ); };
						window.gtag( 'set', 'developer_id.dY2ZhMm', true );
						if( map_full_config.enable_cmode_url_passthrough ) window.gtag( 'set', 'url_passthrough', true );
					}

					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting default value for consent mode (native)' );

					//save starting consent
					MAP_SYS.starting_gconsent = map_full_config?.cmode_v2_default_consent_obj;

					//setting default consent value

					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting default consent (native)' );

					//setting initial current_gconsent value (deep copy using spread operator)
					MAP_SYS.current_gconsent = { ...MAP_SYS.starting_gconsent };

					try {
						if( typeof gtag === 'function' )
						{
							gtag( 'consent', 'default', { ...MAP_SYS.starting_gconsent } );
						}
						else
						{
							MapLogger.warn( MAP_SYS.maplog + 'consent default LOST: gtag unavailable', MAP_SYS.starting_gconsent );
						}
					}
					catch( error )
					{
						console.error( error );
					}

					if( map_early_gcmode ) window.early_starting_gconsent = MAP_SYS.starting_gconsent;
				}

				var cookieValue = MAP_Cookie.read( MAP_CONSENT_STATUS );

				// the stored state is restored only alongside a choice that still holds
				if( cookieValue && map_stored_choice_holds() )
				{
					var this_gconsent = that.maskedStoredConsent( 'google', cookieValue );

					//setting initial current_gconsent value (deep copy using spread operator)
					MAP_SYS.current_gconsent = { ...this_gconsent };

					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting consent with value=' + cookieValue );

					that.updateGoogleConsentbyObj( this_gconsent, false, true );
				}
				else
				{
					that.saveGoogleConsentStatusToCookie( MAP_SYS.current_gconsent );
				}
			}

			return true;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//the four signals of the Google switches set to one value, {} without Consent Mode
	googleConsentForAll: function( value )
	{
		var out = {};

		if( !MAP_SYS?.cmode_v2 ) return out;

		[ 'ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage' ].forEach( function( k ) { out[k] = value; } );

		return out;
	},

	//for each Consent Mode, the signals that an accepted service grants when the panel has no switches for it
	consentModeServices: {
		google: {
			flag: 'cmode_v2',
			cls: 'map-consent-google',
			keys: [ 'ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage' ],
			services: {
				google_analytics: [ 'analytics_storage' ],
				my_agile_pixel_ga: [ 'analytics_storage' ],
				google_tag_manager: [ 'ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage' ],
				stape: [ 'ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage' ]
			}
		},
		clarity: {
			flag: 'clarity_cmode',
			cls: 'map-consent-clarity',
			keys: [ 'clarity_ad_storage', 'clarity_analytics_storage' ],
			services: { microsoft_clarity: [ 'clarity_ad_storage', 'clarity_analytics_storage' ] }
		},
		microsoft: {
			flag: 'microsoft_cmode',
			cls: 'map-consent-microsoft',
			keys: [ 'microsoft_ad_storage' ],
			services: { microsoft_ads: [ 'microsoft_ad_storage' ] }
		}
	},

	//signals of a choice ('accept', 'reject', 'partial' on apiKey) without the switches of a Consent Mode: null with the switches, {} when no signal changes
	consentWithoutSwitches: function( vendor, choice, apiKey )
	{
		try {
			var rule = this.consentModeServices[ vendor ];

			if( !rule || !MAP_SYS?.[ rule.flag ] || !this.settingsModal ) return null;
			if( this.settingsModal.querySelector( '.map-consent-mode-preference-checkbox.' + rule.cls ) ) return null;

			var out = {};

			if( choice === 'reject' )
			{
				rule.keys.forEach( function( k ) { out[k] = 'denied'; } );
				return out;
			}

			// a partial choice on a service that grants none of these signals leaves them as they are
			if( choice === 'partial' && !Object.prototype.hasOwnProperty.call( rule.services, apiKey ) ) return out;

			var acceptedAll = ( choice === 'accept' ) || MAP_Cookie.read( MAP_ACCEPTED_ALL_COOKIE_NAME ) === '1';
			var necessary = !( choice === 'partial' && ( map_optout_strict() || map_refusal_reactivation() ) );

			this.settingsModal.querySelectorAll( '.map_cookie_description_wrapper[data-cookie-api-key]' ).forEach( function( wrapper ) {
				var signals = rule.services[ wrapper.getAttribute( 'data-cookie-api-key' ) ];

				if( !signals ) return;

				var index = wrapper.getAttribute( 'data-cookie-baseindex' );
				// a necessary service counts as accepted, except for a single choice against the honoured signal; a refusal has already returned above
				var accepted = acceptedAll || ( necessary && wrapper.classList.contains( '_always_on' ) ) || ( !!index && MAP_Cookie.read( 'map_cookie_' + index + MAP_POSTFIX ) === '1' );

				signals.forEach( function( k ) { if( out[k] !== 'granted' ) out[k] = accepted ? 'granted' : 'denied'; } );
			});

			return out;
		}
		catch( error )
		{
			console.error( error );
			return null;
		}
	},

	//applies a choice made without switches to the given Consent Modes, a partial one only where a signal changes; kept keys are left alone
	applyConsentWithoutSwitches: function( choice, apiKey, isRestore, vendors, kept )
	{
		var that = this;

		try {
			( vendors || [ 'google', 'clarity', 'microsoft' ] ).forEach( function( vendor ) {
				var consent = that.consentWithoutSwitches( vendor, choice, apiKey );

				if( !consent ) return;

				var current = { google: MAP_SYS.current_gconsent, clarity: MAP_SYS.current_cconsent, microsoft: MAP_SYS.current_mconsent }[ vendor ] || {};
				var keys = Object.keys( consent ).filter( function( k ) { return ( choice !== 'partial' || current[k] !== consent[k] ) && !( kept && kept[k] ); } );

				if( !keys.length ) return;

				if( vendor === 'google' )
				{
					var changed = {};
					keys.forEach( function( k ) { changed[k] = consent[k]; } );

					if( isRestore === true ) that.updateGoogleConsentbyObj( { ...current, ...changed }, true, true );
					else that.updateGoogleConsentbyKeyValues( changed, true );

					return;
				}

				keys.forEach( function( k ) {
					if( vendor === 'clarity' ) that.updateClarityConsent( k, consent[k], true, isRestore === true );
					else that.updateMicrosoftConsent( k, consent[k], true, isRestore === true );
				});
			});
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//every stored service choice still on, of this consent generation, goes to -1: the refusal covers services missing from this page's panel
	refuseUnlistedServices: function()
	{
		try {
			if( typeof MAP_Cookie.getCookieNameList !== 'function' ) return;

			var postfix = ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '';

			MAP_Cookie.getCookieNameList().forEach( function( name ) {
				// catalog services (N) and custom ones (_cN); the value is read fresh, past this page's cache
				var m = /^map_cookie_(?:\d+|_c\d+)(.*)$/.exec( name );

				if( m && m[1] === postfix && map_choice_cookie( name ) === '1' ) MAP_Cookie.set( name, '-1', MAP_SYS.map_cookie_expire );
			});
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//removes a cookie, also with an earlier copy of MAP_Cookie
	dropCookie: function( name )
	{
		if( typeof MAP_Cookie.delete === 'function' ) MAP_Cookie.delete( name );
		else MAP_Cookie.set( name, '', -1 );
	},

	//checks a stored implicit consent against the opt-out request, the privacy signal and the geo zone
	reconcileImplicitConsent: function()
	{
		try {
			if( this.isSplitPreview() ) return '';

			// an «accept all» of the advertising partners given without the signal is undone; the other choices stay
			if( map_iab_optin_voided() ) this.voidIabOptin();

			var why = map_implicit_consent_void();

			// the stored refusal is restored, the exceptions kept; the signal never records a second refusal
			if( why === 'optout' )
			{
				this.pruneOptOutExceptions();

				if( map_cookie_on() ) this.reconcileOptOutSave();
				else if( this.optoutNeedsRefusal() ) this.refuseImplicitConsent( true );

				this.applyRefusalSignals( true );

				return why;
			}

			if( why === 'gpc' && map_implicit_consent_valid() )
			{
				if( this.refuseImplicitConsent() ) this.markSignalOptOut();
			}
			else if( why === 'gpc' && !map_optout_strict() )
			{
				// held until the zone is known: nothing is recorded
				MAP_SYS.signal_held = true;
				MAP_SYS.signal_hold_seen = true;
			}
			else if( why === 'gpc' ) this.refuseBySignal();
			if( why === 'block' ) this.revokeImplicitConsent();

			// a refusal already stored stays as it is, the signal still leaves the mark
			if( !why && map_gpc_active() &&
				MAP_Cookie.read( MAP_ACCEPTED_ALL_COOKIE_NAME ) === '-1' &&
				MAP_Cookie.read( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) !== '1' )
			{
				this.markSignalOptOut();
			}

			// in every zone, a visitor without a stored choice
			if( !why && map_signal_strict() &&
				!MAP_Cookie.exists( MAP_ACCEPTED_ALL_COOKIE_NAME ) &&
				!MAP_Cookie.exists( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) )
			{
				MapLogger.log( 'MAP-GEO', 'strict signal and no choice → refusal recorded, no banner' );
				this.refuseBySignal();
				why = 'gpc';
			}

			// a kept refusal is written again as it was, with no new date
			if( !why && map_refusal_kept() &&
				!MAP_Cookie.exists( MAP_ACCEPTED_ALL_COOKIE_NAME ) &&
				!MAP_Cookie.exists( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) )
			{
				MapLogger.log( 'MAP-GEO', 'kept refusal and no choice → refusal written again, no banner' );
				if( this.refuseImplicitConsent() ) this.updateSomeConsentGivenStatus();
			}

			return why;
		}
		catch( error )
		{
			console.error( error );
			return '';
		}
	},

	//the refusal kept under the opt-out, written when it is needed or due, as one write
	reconcileOptOutSave: function()
	{
		var that = this;
		var due = map_cookie_rule( 'reconcile' );

		if( !due ) return false;

		var stored = map_cookie_view_values( map_cookie_view( null ).names );

		return map_cookie_gesture( 'whole', function() {
			var done = that.refuseImplicitConsent( true );

			// the mark goes with the refusal also when its value is the same
			due.sets.forEach( function( s ) { if( s[0] === map_refusal_mark_name() ) MAP_Cookie.set( s[0], s[1], s[2] ); } );

			// each active Consent Mode keeps its stored state here; the signals of the refusal follow in their own write
			[ [ 'cmode_v2', MAP_CONSENT_STATUS ], [ 'microsoft_cmode', MAP_MICROSOFT_CONSENT_STATUS ], [ 'clarity_cmode', MAP_CLARITY_CONSENT_STATUS ] ].forEach( function( p ) {
				if( MAP_SYS?.[ p[0] ] && typeof stored[ p[1] ] === 'string' ) MAP_Cookie.set( p[1], stored[ p[1] ], MAP_SYS.map_cookie_expire );
			});

			return done;
		}, { unlisted: false, renew: due.renew === true } );
	},

	//turns an implicit consent into a refusal, as no choice event; true keeps the services and keys allowed under the opt-out
	refuseImplicitConsent: function( keepExceptions )
	{
		return map_cookie_gesture( 'whole', () => {
		var that = this;

		try {
			MapLogger.log( 'MAP-GEO', 'GPC → refusal recorded without a choice event' );

			// a refusal takes the place of an «accept all» still on its way, and leaves nothing of a past one
			that.iabGestureNext();

			// a refusal of everything: on the next page the module realigns to the refused choice
			if( MAP_Cookie.exists( map_iab_optin_name() ) ) that.dropCookie( map_iab_optin_name() );

			var keep = ( keepExceptions === true );
			var kept = keep ? map_optout_excepted_keys() : {};
			var googleConsent = {};

			that.settingsModal.querySelectorAll( '.map-consent-mode-preference-checkbox' ).forEach( function( elem ) {
				var consent_key = elem.getAttribute( 'data-consent-key' );

				if( kept[ consent_key ] ) return;

				elem.value = '0';
				MAP.mapSyncSlider( elem );

				if( elem.classList.contains( 'map-consent-clarity' ) ) that.updateClarityConsent( consent_key, 'denied', true, true );
				if( elem.classList.contains( 'map-consent-microsoft' ) ) that.updateMicrosoftConsent( consent_key, 'denied', true, true );
				if( elem.classList.contains( 'map-consent-google' ) ) googleConsent[consent_key] = 'denied';
			});

			if( !Object.keys( googleConsent ).length ) googleConsent = that.consentWithoutSwitches( 'google', 'reject' ) || {};

			Object.keys( kept ).forEach( function( k ) { delete googleConsent[k]; } );

			that.applyConsentWithoutSwitches( 'reject', null, true, [ 'clarity', 'microsoft' ], kept );

			// sent even when unchanged: an earlier restore may have granted
			if( Object.keys( googleConsent ).length ) that.updateGoogleConsentbyObj( { ...( MAP_SYS.current_gconsent || {} ), ...googleConsent }, true, true );

			that.settingsModal.querySelectorAll( '.map-user-preference-checkbox' ).forEach( function( elem ) {
				var id = elem.getAttribute( 'data-cookie-baseindex' );

				if( keep && map_optout_excepted( 'c' + id ) ) return;

				MAP_Cookie.set( 'map_cookie_' + id + MAP_POSTFIX, '-1', MAP_SYS.map_cookie_expire );
				elem.value = '0';
				MAP.mapSyncSlider( elem );
			});

			that.settingsModal.querySelectorAll( '.map-user-iab-preference-checkbox' ).forEach( function( elem ) {
				elem.classList.remove( 'map-flags' );
				elem.value = '0';
				MAP.mapSyncSlider( elem );
			});

			MAP_Cookie.set( MAP_ACCEPTED_ALL_COOKIE_NAME, '-1', MAP_SYS.map_cookie_expire );
			MAP_Cookie.set( MAP_ACCEPTED_SOMETHING_COOKIE_NAME, '-1', MAP_SYS.map_cookie_expire );
			that.writeRefusalMark( 'r', true );

			if( typeof window.MAPUpdateGPP === 'function' ) window.MAPUpdateGPP( true );

			// last, so that a refusal stopped halfway is tried again on the next page
			that.dropCookie( map_implicit_consent_name() );

			if( typeof window.CookieShield?.resetAcceptedAllCache === 'function' ) window.CookieShield.resetAcceptedAllCache();

			(async() => {
				while( !MAP_SYS.map_document_load )
				{
					await new Promise( resolve => setTimeout( resolve, 10 ) );
				}

				if( typeof window.MAPIABTCF_denyAllConsent === 'function' )
				{
					window.MAPIABTCF_denyAllConsent( true );
					that.updateSomeConsentGivenStatus();
				}
			})();

			return true;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
		}, { unlisted: false } );
	},

	//records a refusal for a privacy signal, as no choice event
	refuseBySignal: function()
	{
		var that = this;

		try {
			that.updateLastConsentRecords();

			var done = that.refuseImplicitConsent();

			if( MAP_Cookie.exists( map_iab_optin_name() ) ) that.dropCookie( map_iab_optin_name() );

			if( done ) that.markSignalOptOut();

			// in the US zone without blocking the refusal outlasts the signal
			if( done ) that.keepSignalReapply();

			that.updateSomeConsentGivenStatus();

			return done;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//where the site offers the opt-out tab the signal is an opt-out request, and leaves the mark
	markSignalOptOut: function()
	{
		try {
			if( typeof map_full_config !== 'undefined' && !!map_full_config && map_full_config.ccpa_optout_tab === true &&
				!this.isSplitPreview() && !map_optout_holds() && map_gpc_active() )
			{
				this.writeOptOutMark( 'gpc' );
				return true;
			}
		}
		catch( error )
		{
			console.error( error );
		}

		return false;
	},

	//shows the opt-out status in the preferences panel; true reads the advertising choice from the switches
	updateOptOutStatus: function( iabFromSwitches )
	{
		try {
			var honored = map_optout_honored( iabFromSwitches );
			var el = document.getElementById( 'map-optout-status' );

			if( el ) el.hidden = !honored;

			// the advertising choice becomes readable once the vendor list in progress arrives
			var load = ( !honored && !map_iab_choice_known() ) ? MAP_SYS.iab_full_init_promise : null;

			if( load && typeof load.then === 'function' && this.optout_status_wait !== load )
			{
				this.optout_status_wait = load;
				load.then( function() { MAP.updateOptOutStatus(); }, function() {} );
			}

			// the privacy request tab and the policy page follow a change
			if( typeof this.optout_status_shown === 'boolean' && this.optout_status_shown !== honored ) this.emitOptOutEvent( 'myagileprivacy_optout_status', { honored: honored } );

			this.optout_status_shown = honored;

			this.updateGpcMark( honored, iabFromSwitches === true );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//the browser signal mark, null when the page has none
	gpcMarkBox: function()
	{
		return document.getElementById( 'map-gpc-mark' );
	},

	//wording of the signal on this page: 'detected' only where the site declares no sale and no advertising module is loaded
	gpcMarkVariant: function( box )
	{
		var iab = typeof map_full_config !== 'undefined' && !!map_full_config && !!map_full_config.load_iab_tcf;

		return ( box && box.getAttribute( 'data-map-variant' ) === 'detected' && box.hasAttribute( 'data-map-detected-short' ) && !iab ) ? 'detected' : 'honored';
	},

	//the mark texts for a state: full sentence, short word and accessible name
	gpcMarkTexts: function( box, state )
	{
		var key = ( state === 'choices' ) ? 'choices' : this.gpcMarkVariant( box );
		var read = function( part ) { return box.getAttribute( 'data-map-' + key + '-' + part ) || ''; };

		return { full: ( key === 'choices' ) ? read( 'short' ) : read( 'full' ), short: read( 'short' ), label: read( 'label' ) };
	},

	//state of the mark: 'honored', 'choices' or 'none'; passing marks a 'none' still on its way, exit a signal no longer active
	gpcMarkState: function( honored, iabFromSwitches )
	{
		var out = { state: 'none', passing: false, exit: !map_gpc_active() };

		try {
			var box = this.gpcMarkBox();

			if( !box || out.exit ) return out;

			var sys = ( typeof MAP_SYS !== 'undefined' && MAP_SYS ) ? MAP_SYS : {};
			var settled = ( this.gpc_mark_settled === true );
			var iab = 'known';

			if( iabFromSwitches !== true && !map_iab_choice_known() )
			{
				iab = ( !( sys.iab_pending_consent && sys.iab_pending_consent !== 'deny' ) && map_iab_stored_consent() === true ) ? 'positive' : 'unknown';
			}

			var overrides = map_signal_overrides();
			var ready = settled && map_gpc_treated() && map_optout_status_ready();

			if( ready && honored === true )
			{
				out.state = 'honored';
				return out;
			}

			var own = ready && this.hasPositiveChoice( iabFromSwitches === true );

			if( ready && ( own || iab === 'positive' ) && !overrides && ( iab !== 'unknown' || own ) && box.hasAttribute( 'data-map-choices-short' ) )
			{
				out.state = 'choices';
				return out;
			}

			var zone = !!( sys.geo_enabled && !sys.geo_resolved );

			// a known zone where the signal is not treated is a certain exit
			out.passing = ( zone || map_gpc_treated() ) && ( overrides || iab === 'unknown' || !settled || zone );
		}
		catch( error )
		{
			console.error( error );
		}

		return out;
	},

	//true when this tab already showed the full sentence of the mark
	gpcShown: function()
	{
		try {
			return window.sessionStorage.getItem( 'map_gpc_shown' ) === '1';
		}
		catch( e )
		{
			return false;
		}
	},

	//records, or with false forgets, that the full sentence was shown in this tab
	gpcShownWrite: function( on )
	{
		try {
			if( on ) window.sessionStorage.setItem( 'map_gpc_shown', '1' );
			else window.sessionStorage.removeItem( 'map_gpc_shown' );
		}
		catch( e ) {}
	},

	//shows, changes or removes the browser signal mark; called after every opt-out status update
	updateGpcMark: function( honored, iabFromSwitches )
	{
		var that = this;

		try {
			var box = this.gpcMarkBox();
			var st = this.gpcMarkState( honored, iabFromSwitches );

			this.syncOptOutStatusVariant( box );

			if( st.exit ) this.gpcShownWrite( false );

			if( !box ) return;

			var prev = this.gpc_mark_state || 'none';

			// a passing state keeps what is shown, for two seconds at most from the first one
			if( st.state === 'none' && st.passing && !this.gpc_mark_expired )
			{
				if( prev !== 'none' && !this.gpc_mark_deadline )
				{
					this.gpc_mark_deadline = setTimeout( function() {
						that.gpc_mark_deadline = null;
						that.gpc_mark_expired = true;
						that.updateOptOutStatus();
					}, 2000 );
				}

				return;
			}

			clearTimeout( this.gpc_mark_deadline );
			this.gpc_mark_deadline = null;

			if( !( st.state === 'none' && st.passing ) ) this.gpc_mark_expired = false;

			var status = document.getElementById( 'map-gpc-choices-status' );

			if( status ) status.hidden = ( st.state !== 'choices' );

			if( st.state === 'none' )
			{
				if( this.gpc_mark_mounted ) this.unmountGpcMark();

				this.gpc_mark_state = 'none';

				return;
			}

			var texts = this.gpcMarkTexts( box, st.state );

			if( prev === 'none' || !this.gpc_mark_mounted )
			{
				this.gpc_mark_phase = ( st.state === 'honored' && !this.gpcShown() ) ? 'full' : 'mark';
				this.gpc_full_left = 6000;
				this.gpc_full_started = false;
				this.gpc_announce = null;
			}
			else if( prev !== st.state || this.gpc_mark_texts_key !== texts.label )
			{
				if( this.gpc_mark_phase === 'full' ) this.gpcMarkShrink();

				if( prev !== st.state ) this.gpc_announce = texts.label;
			}

			this.gpc_mark_state = st.state;
			this.gpc_mark_texts_key = texts.label;

			this.mountGpcMark( box, st.state, texts );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//the panel status line speaks of the detected signal while the signal is on and the page wording is 'detected'
	syncOptOutStatusVariant: function( box )
	{
		try {
			var el = document.getElementById( 'map-optout-status' );
			var h = el ? el.querySelector( '.map-optout-status-honored' ) : null;
			var d = el ? el.querySelector( '.map-optout-status-detected' ) : null;

			if( !h || !d ) return;

			var detected = map_gpc_active() && this.gpcMarkVariant( box ) === 'detected';

			h.hidden = detected;
			d.hidden = !detected;
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//writes texts, phase and colors of the mark, then places it
	mountGpcMark: function( box, state, texts )
	{
		var that = this;
		var button = box.querySelector( '.map-gpc-mark' );

		if( !button ) return;

		this.gpcMarkWrite( button, texts, this.gpc_mark_phase );

		box.classList.toggle( 'map-gpc-choices', state === 'choices' );

		if( !this.gpc_mark_mounted )
		{
			box.style.setProperty( '--map-gpc-accent', box.getAttribute( 'data-map-accent' ) || '#444444' );
			box.style.setProperty( '--map-radius-gpc', ( parseInt( box.getAttribute( 'data-map-radius' ), 10 ) || 0 ) + 'px' );

			this.gpc_mark_mounted = true;
		}

		if( box.getAttribute( 'data-map-gpc-bound' ) !== '1' )
		{
			box.setAttribute( 'data-map-gpc-bound', '1' );

			button.addEventListener( 'click', function( e ) {
				e.preventDefault();
				that.openPanelFromGpcMark( button );
			});

			box.addEventListener( 'mouseenter', function() { that.gpc_hover = true; that.gpcMarkSync(); } );
			box.addEventListener( 'mouseleave', function() { that.gpc_hover = false; that.gpcMarkSync(); } );
			box.addEventListener( 'focusin', function() { that.gpc_focus = true; that.gpcMarkSync(); } );
			box.addEventListener( 'focusout', function() { that.gpc_focus = false; that.gpcMarkSync(); } );

			var sync = function() { that.gpcMarkSync(); };
			var frame = null;

			window.addEventListener( 'myagileprivacy_bar_shown', sync );
			window.addEventListener( 'myagileprivacy_bar_hidden', sync );
			window.addEventListener( 'resize', sync );

			if( this.showagain_elm && typeof MutationObserver !== 'undefined' )
			{
				new MutationObserver( function() {
					if( frame ) return;
					frame = window.requestAnimationFrame( function() { frame = null; that.gpcMarkSync(); } );
				}).observe( this.showagain_elm, { attributes: true, attributeFilter: [ 'style', 'class' ] } );
			}

			if( typeof ResizeObserver !== 'undefined' )
			{
				var resized = new ResizeObserver( function() { that.gpcMarkMeasure(); } );

				if( this.showagain_elm ) resized.observe( this.showagain_elm );
				resized.observe( box );
			}
		}

		this.gpcInlineStart( box, state, texts );
		this.gpcMarkSync();
	},

	//texts, phase and accessible name of one mark button
	gpcMarkWrite: function( button, texts, phase )
	{
		var put = function( sel, text ) { var el = button.querySelector( sel ); if( el && el.textContent !== text ) el.textContent = text; };

		put( '.map-gpc-full', texts.full );
		put( '.map-gpc-short', texts.short );
		put( '.map-gpc-sr', ' ' + texts.label );

		button.setAttribute( 'data-map-gpc-phase', phase );

		if( phase === 'mark' ) button.setAttribute( 'aria-label', texts.label );
		else button.removeAttribute( 'aria-label' );
	},

	//from the full sentence to the short mark
	gpcMarkShrink: function()
	{
		try {
			clearTimeout( this.gpc_full_timer );
			this.gpc_full_timer = null;

			if( this.gpc_mark_phase !== 'full' ) return;

			this.gpc_mark_phase = 'mark';

			var box = this.gpcMarkBox();
			var button = box ? box.querySelector( '.map-gpc-mark' ) : null;

			if( button )
			{
				this.gpcMarkWrite( button, this.gpcMarkTexts( box, this.gpc_mark_state ), 'mark' );
				button.classList.add( 'map-gpc-shrinking' );
			}

			this.gpcLive( '' );
			this.gpcMarkMeasure();
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//writes the status region, never sooner than half a second after the region was first seen; clear: ms after which it empties again
	gpcLive: function( text, clear )
	{
		var that = this;

		var live = document.getElementById( 'map-gpc-live' );

		clearTimeout( this.gpc_live_timer );
		this.gpc_live_timer = null;

		if( !live ) return;

		if( !this.gpc_live_seen || this.gpc_live_node !== live )
		{
			this.gpc_live_seen = Date.now();
			this.gpc_live_node = live;
		}

		live.textContent = '';

		if( !text ) return;

		var wait = Math.max( 0, this.gpc_live_seen + 500 - Date.now() );

		this.gpc_live_timer = setTimeout( function() {
			live.textContent = text;
			that.gpc_live_timer = clear ? setTimeout( function() { live.textContent = ''; }, clear ) : null;
		}, wait );
	},

	//true when the tab should be on the page: switched on, or the page has no consent link of its own
	gpcTabWanted: function()
	{
		return Boolean( this.settings && this.settings.showagain_tab ) ||
			!document.querySelector( '.showConsentAgain:not(.map_custom_notify):not(.map_inline_notify)' );
	},

	//places the mark beside the tab or as a line at the bottom, shows it when nothing covers its place, and runs the full sentence timer
	gpcMarkSync: function()
	{
		try {
			var box = this.gpcMarkBox();

			if( !box || !this.gpc_mark_mounted ) return;

			var tab = this.showagain_elm;
			var line = !this.gpcTabWanted();
			var place = line || !!( tab && tab.isConnected && window.getComputedStyle( tab ).display !== 'none' );
			var shown = place && !this.bar_open;
			var root = document.documentElement;

			box.classList.toggle( 'map-gpc-line', line );
			box.classList.toggle( 'map-gpc-pill', !line );
			box.hidden = !shown;

			if( line && shown && !root.classList.contains( 'map-gpc-has-line' ) )
			{
				root.style.setProperty( '--map-gpc-body-pb0', window.getComputedStyle( document.body ).paddingBottom || '0px' );
				root.classList.add( 'map-gpc-has-line' );
			}
			else if( !( line && shown ) && root.classList.contains( 'map-gpc-has-line' ) )
			{
				this.gpcLineOff();
			}

			this.gpcMarkMeasure();

			var help = document.getElementById( 'map-hidden-banner-help' );
			var visible = shown && !this.isSettingsPopupOpen() && !( help && help.classList.contains( 'map-show' ) );

			if( this.gpc_mark_phase === 'full' )
			{
				if( visible && !this.gpc_full_started )
				{
					this.gpc_full_started = true;
					this.gpcShownWrite( true );
					this.gpcLive( this.gpcMarkTexts( box, this.gpc_mark_state ).full );
				}

				var run = visible && this.gpc_full_started && !this.gpc_hover && !this.gpc_focus;

				if( run && !this.gpc_full_timer )
				{
					var that = this;

					this.gpc_full_at = Date.now();
					this.gpc_full_timer = setTimeout( function() { that.gpcMarkShrink(); }, Math.max( 0, this.gpc_full_left ) );
				}
				else if( !run && this.gpc_full_timer )
				{
					clearTimeout( this.gpc_full_timer );
					this.gpc_full_timer = null;
					this.gpc_full_left -= Date.now() - this.gpc_full_at;
				}
			}

			if( visible && this.gpc_announce )
			{
				this.gpcLive( this.gpc_announce, 5000 );
				this.gpc_announce = null;
			}
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//removes the bottom room reserved for the line
	gpcLineOff: function()
	{
		var root = document.documentElement;

		root.classList.remove( 'map-gpc-has-line' );
		root.style.removeProperty( '--map-gpc-body-pb0' );
		root.style.removeProperty( '--map-gpc-line-h' );
	},

	//sizes the mark takes from the tab, the line and the blocked content bar
	gpcMarkMeasure: function()
	{
		try {
			var box = this.gpcMarkBox();

			if( !box || box.hidden ) return;

			if( box.classList.contains( 'map-gpc-line' ) )
			{
				var bar = document.getElementById( 'map-blocked-content-notification-area' );
				var lift = ( bar && bar.classList.contains( 'isBottom' ) && bar.getClientRects().length > 0 ) ? Math.round( bar.getBoundingClientRect().height ) : 0;

				box.style.setProperty( '--map-gpc-line-bottom', lift + 'px' );
				document.documentElement.style.setProperty( '--map-gpc-line-h', Math.round( box.getBoundingClientRect().height + lift ) + 'px' );

				return;
			}

			var tab = this.showagain_elm;

			if( !tab ) return;

			var r = tab.getBoundingClientRect();

			box.style.setProperty( '--map-gpc-tab-w', Math.round( r.width ) + 'px' );
			box.style.setProperty( '--map-gpc-tab-h', Math.round( r.height ) + 'px' );
			box.style.setProperty( '--map-gpc-pill-bottom', Math.round( 10 + Math.max( 0, ( r.height - box.getBoundingClientRect().height ) / 2 ) ) + 'px' );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//the mark opens the preferences panel, on the opt-out tab where the signal prevails
	openPanelFromGpcMark: function( button )
	{
		try {
			this.gpcMarkShrink();

			if( !this.openPanelForSignal( button ) ) this.openSettingsPopup( button );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//takes the mark away; focus that was on it, or would come back to it, goes to the nearest consent control
	unmountGpcMark: function()
	{
		try {
			var box = this.gpcMarkBox();
			var inside = function( el ) { return !!( el && el.closest && el.closest( '#map-gpc-mark, .map-gpc-inline' ) ); };
			var active = inside( document.activeElement );
			var opener = inside( this.settings_return );
			var fallback = ( active || opener ) ? this.gpcFocusFallback() : null;

			clearTimeout( this.gpc_full_timer );
			this.gpc_full_timer = null;
			this.gpc_mark_phase = 'mark';
			this.gpc_full_started = false;
			this.gpc_announce = null;
			this.gpc_mark_mounted = false;
			this.gpc_mark_texts_key = null;

			if( opener ) this.settings_return = fallback;

			this.gpcInlineStop();

			if( box )
			{
				box.hidden = true;
				box.classList.remove( 'map-gpc-choices' );
			}

			this.gpcLineOff();
			this.gpcLive( '' );

			var status = document.getElementById( 'map-gpc-choices-status' );

			if( status ) status.hidden = true;

			if( active && fallback && !this.isSettingsPopupOpen() ) fallback.focus();
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//the first reachable consent control: the tab, the site's own link, the main content, else the main area itself
	gpcFocusFallback: function()
	{
		var reachable = function( el ) {
			return !!( el && el.isConnected && el.getClientRects().length > 0 && el.tabIndex >= 0 && !el.disabled &&
				!el.closest( '[inert], [aria-hidden="true"], #map-gpc-mark, .map-gpc-inline' ) );
		};

		var tab = this.showagain_elm ? this.showagain_elm.querySelector( '.showConsent' ) : null;

		if( reachable( tab ) ) return tab;

		var own = Array.prototype.slice.call( document.querySelectorAll( '.showConsentAgain:not(.map_custom_notify):not(.map_inline_notify)' ) ).find( reachable );

		if( own ) return own;

		var main = document.querySelector( 'main, [role="main"]' );
		var first = main ? Array.prototype.slice.call( main.querySelectorAll( 'a[href], button, input, select, textarea, [tabindex]' ) ).find( reachable ) : null;

		if( first ) return first;

		var last = main || document.body;

		if( !last.hasAttribute( 'tabindex' ) )
		{
			last.setAttribute( 'tabindex', '-1' );
			last.addEventListener( 'blur', function drop() { last.removeAttribute( 'tabindex' ); last.removeEventListener( 'blur', drop ); } );
		}

		return last;
	},

	//copies of the mark after the last link of every group of [myagileprivacy_do_not_sell] links, kept for links added later
	gpcInlineStart: function( box, state, texts )
	{
		var that = this;

		try {
			if( box.getAttribute( 'data-map-variant' ) !== 'honored' ) return;

			this.gpc_inline_state = { state: state, texts: texts, accent: box.getAttribute( 'data-map-accent' ) || '#444444' };

			this.gpcInlineScan( null );

			if( this.gpc_inline_observer || typeof MutationObserver === 'undefined' || !document.body ) return;

			var pending = [];
			var full = false;
			var frame = null;
			var flush = function() {
				frame = null;
				var links = full ? null : pending;
				pending = [];
				full = false;
				that.gpcInlineScan( links );
			};

			this.gpc_inline_observer = new MutationObserver( function( records ) {
				records.forEach( function( r ) {
					Array.prototype.forEach.call( r.addedNodes, function( n ) {
						if( n.nodeType !== 1 || ( n.closest && n.closest( '.map-gpc-inline, #map-inject-root' ) ) ) return;
						if( n.matches( 'a.map-do-not-sell' ) ) pending.push( n );
						if( n.getElementsByTagName( 'a' ).length ) Array.prototype.push.apply( pending, n.querySelectorAll( 'a.map-do-not-sell' ) );
					});
					Array.prototype.forEach.call( r.removedNodes, function( n ) {
						if( n.nodeType === 1 && ( n.matches( 'a.map-do-not-sell' ) || ( n.getElementsByTagName( 'a' ).length && n.querySelector( 'a.map-do-not-sell' ) ) ) ) full = true;
					});
				});

				if( ( full || pending.length ) && !frame ) frame = window.requestAnimationFrame( flush );
			});

			this.gpc_inline_observer.observe( document.body, { childList: true, subtree: true } );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//stops watching the links and removes the copies
	gpcInlineStop: function()
	{
		if( this.gpc_inline_observer )
		{
			this.gpc_inline_observer.disconnect();
			this.gpc_inline_observer = null;
		}

		this.gpc_inline_state = null;

		document.querySelectorAll( '.map-gpc-inline' ).forEach( function( n ) { n.remove(); } );
	},

	//one copy after the last link of each group: null scans the whole page
	gpcInlineScan: function( links )
	{
		var that = this;
		var cfg = this.gpc_inline_state;

		if( !cfg ) return;

		var sibling = function( node, next ) {
			var s = next ? node.nextSibling : node.previousSibling;
			while( s && s.nodeType === 3 && !/\S/.test( s.nodeValue ) ) s = next ? s.nextSibling : s.previousSibling;
			return s;
		};
		var isLink = function( n ) { return !!( n && n.nodeType === 1 && n.matches( 'a.map-do-not-sell' ) ); };

		// copies left without their link, or no longer after the last one, go
		document.querySelectorAll( '.map-gpc-inline' ).forEach( function( span ) {
			if( !isLink( sibling( span, false ) ) || isLink( sibling( span, true ) ) ) span.remove();
		});

		var list = links ? links : Array.prototype.slice.call( document.querySelectorAll( 'a.map-do-not-sell' ) );

		list.forEach( function( a ) {
			if( !a.isConnected || ( a.closest && a.closest( '#map-inject-root' ) ) ) return;

			var last = a;

			while( isLink( sibling( last, true ) ) ) last = sibling( last, true );

			var after = sibling( last, true );
			var span = ( after && after.nodeType === 1 && after.classList.contains( 'map-gpc-inline' ) ) ? after : null;

			if( !span )
			{
				span = document.createElement( 'span' );
				span.className = 'map-gpc-inline';
				span.setAttribute( 'data-nosnippet', '' );
				span.setAttribute( 'data-wg-notranslate', '' );
				span.innerHTML = '<button type="button" class="map-gpc-mark" aria-haspopup="dialog"><span class="map-gpc-check" aria-hidden="true"></span><span class="map-gpc-word map-gpc-full"></span><span class="map-gpc-word map-gpc-short"></span><span class="map-gpc-sr"></span></button>';

				var button = span.querySelector( 'button' );

				button.addEventListener( 'click', function( e ) {
					e.preventDefault();
					that.openPanelFromGpcMark( button );
				});

				last.parentNode.insertBefore( span, last.nextSibling );
			}

			span.style.setProperty( '--map-gpc-accent', cfg.accent );
			span.classList.toggle( 'map-gpc-choices', cfg.state === 'choices' );
			that.gpcMarkWrite( span.querySelector( 'button' ), cfg.texts, 'mark' );
		});
	},

	//true when a positive choice is stored: accept all, a service, a consent mode switch or an advertising purpose
	hasPositiveChoice: function( iabFromSwitches )
	{
		var that = this;

		try {
			if( map_choice_cookie( MAP_ACCEPTED_ALL_COOKIE_NAME ) === '1' ) return true;

			var found = false;

			that.settingsModal.querySelectorAll( '.map-user-preference-checkbox' ).forEach( function( elem ) {
				if( MAP_Cookie.read( 'map_cookie_' + elem.getAttribute( 'data-cookie-baseindex' ) + MAP_POSTFIX ) === '1' ) found = true;
			});

			// the consent mode switches only: without them the signals follow the services, already counted above
			that.settingsModal.querySelectorAll( '.map-consent-mode-preference-checkbox' ).forEach( function( elem ) {
				if( elem.value === '1' ) found = true;
			});

			// the advertising switches already carry a choice the bundle records only after the page load
			if( iabFromSwitches )
			{
				that.settingsModal.querySelectorAll( '.map-user-iab-preference-checkbox' ).forEach( function( elem ) {
					if( elem.value === '1' ) found = true;
				});
			}
			else if( typeof window.MAPIABTCF_getSomePositiveConsentStatus === 'function' && window.MAPIABTCF_getSomePositiveConsentStatus() ) found = true;

			return found;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//marks a positive choice saved from the preferences panel while the signal or a kept refusal holds; true reads the advertising choice from the switches
	markSignalConsent: function( iabFromSwitches )
	{
		try {
			if( !map_optout_strict() || this.isSplitPreview() ) return;

			var name = map_signal_consent_name();
			var date = MAP_Cookie.read( MAP_LAST_CONSENT_MODIFY_DATE );

			// a panel served without the conflict notice cannot collect that consent
			var informed = !!document.getElementById( 'map-gpc-conflict' );
			var positive = this.hasPositiveChoice( iabFromSwitches === true );

			if( date && informed && positive ) MAP_Cookie.set( name, date, MAP_SYS.map_cookie_expire );
			else if( MAP_Cookie.exists( name ) ) this.dropCookie( name );

			// a consent saved with the signal on is no longer the one given without it
			if( date && informed && positive && map_gpc_active() && !this.iab_voiding && !this.iab_void_failed && !MAP_SYS.iab_pending_consent && MAP_Cookie.exists( map_iab_optin_name() ) ) this.dropCookie( map_iab_optin_name() );

			if( typeof window.CookieShield?.resetAcceptedAllCache === 'function' ) window.CookieShield.resetAcceptedAllCache();

			this.updateOptOutStatus( iabFromSwitches === true );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//adds a letter to the refusal mark, or removes it; null removes the whole mark
	writeRefusalMark: function( letter, on )
	{
		try {
			var name = map_refusal_mark_name();
			var have = MAP_Cookie.read( name );
			var r = ( letter === 'r' ) ? on : ( letter !== null && map_refusal_mark( 'r' ) );
			var p = ( letter === 'p' ) ? on : ( letter !== null && map_refusal_mark( 'p' ) );
			var value = ( r ? 'r' : '' ) + ( p ? 'p' : '' );

			if( value === have ) return;

			if( value ) MAP_Cookie.set( name, value, MAP_SYS.map_cookie_expire );
			else if( have !== null ) this.dropCookie( name );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//after a gesture in the panel: every non necessary service off counts as the banner's refusal, and on the partners the letter p follows their switches; optIn: «accept all» confirmed in its complete form; act: 'on' or 'off' when the gesture turned something on or off, 'accept' for «accept all» of the partners
	markManualRefusal: function( iabGesture, turnedOn, optIn, act )
	{
		return map_cookie_gesture( 'point', () => {
		var that = this;

		try {
			if( that.isSplitPreview() || !that.settingsModal ) return;

			map_forget_choice_cookies();

			// the letter as it was before this gesture
			var fresh = !map_refusal_mark( 'r' );
			var passage = false;

			if( iabGesture === true )
			{
				var partnerOn = false;

				that.settingsModal.querySelectorAll( '.map-user-iab-preference-checkbox' ).forEach( function( elem ) {
					if( elem.value === '1' ) partnerOn = true;
				});

				that.writeRefusalMark( 'p', !partnerOn );

				// no partner left on: only the Google signals of the «accept all», if any, remain in its mark
				if( !partnerOn && !map_iab_optin_keys().length ) that.dropIabOptinSettled();
			}

			if( map_choice_cookie( MAP_ACCEPTED_ALL_COOKIE_NAME ) === '-1' && !that.hasPositiveChoice( iabGesture === true ) )
			{
				that.writeRefusalMark( 'r', true );
				that.applyConsentWithoutSwitches( 'reject', null, false );
				passage = true;
			}
			// an opt-in for the advertising partners, confirmed: the letter goes
			else if( optIn === true && map_refusal_mark( 'r' ) )
			{
				that.writeRefusalMark( 'r', false );
			}
			// this gesture turned something on that no guard asked to confirm: the letter goes, so the signal never says opted out over it
			else if( turnedOn === true && !that.ccpa_signal_granting && map_refusal_mark( 'r' ) && !map_optout_holds() && !map_optout_strict() && !map_refusal_reactivation() )
			{
				that.writeRefusalMark( 'r', false );
			}

			if( typeof window.MAPRefreshGPP === 'function' ) window.MAPRefreshGPP();

			// what the gesture leaves of a refusal kept or only applied again
			that.keepPanelRefusal( passage, fresh, iabGesture === true, act );
		}
		catch( error )
		{
			console.error( error );
		}
		} );
	},

	//once the zone is known: the signal honoured on the visitor's state records the refusal, otherwise a consent held on this page is released
	settleSignalHold: function()
	{
		try {
			if( this.isSplitPreview() ) return;

			this.updateSignalConflict();

			if( map_signal_strict() )
			{
				MAP_SYS.signal_held = false;

				map_cookie_prev_head_settle();

				if( map_signal_overrides() || ( !MAP_Cookie.exists( MAP_ACCEPTED_ALL_COOKIE_NAME ) && !MAP_Cookie.exists( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) ) )
				{
					this.reconcileImplicitConsent();
				}

				// a stored consent still set aside means the refusal was not recorded: the string stays held
				if( !map_signal_overrides() && typeof window.MAPIABTCF_settleSignalHold === 'function' ) window.MAPIABTCF_settleSignalHold();

				return;
			}

			if( MAP_SYS.signal_held !== true || map_signal_held() ) return;

			MAP_SYS.signal_held = false;

			if( typeof window.MAPIABTCF_settleSignalHold === 'function' ) window.MAPIABTCF_settleSignalHold();

			MapLogger.log( 'MAP-GEO', 'zone known → consent held on this page released' );

			if( typeof window.CookieShield?.resetAcceptedAllCache === 'function' ) window.CookieShield.resetAcceptedAllCache();

			var gconsent = this.exportGoogleConsentObjectFromCookie();

			if( gconsent ) this.updateGoogleConsentbyObj( { ...( MAP_SYS.current_gconsent || {} ), ...gconsent }, false, true );

			this.setupClarityConsentMode();
			this.setupMicrosoftConsentMode();

			this.updateSomeConsentGivenStatus();
			this.tryToUnblockScripts( false, null );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//shows the conflict notice in the preferences panel and ties it to the switches
	updateSignalConflict: function()
	{
		try {
			var el = document.getElementById( 'map-gpc-conflict' );

			if( !el || !this.settingsModal ) return;

			var on = map_signal_strict() && !this.isSplitPreview();

			el.hidden = !on;

			this.settingsModal.querySelectorAll( '.map-slider[role="checkbox"]' ).forEach( function( slider ) {
				var ids = ( slider.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( function( x ) { return x && x !== 'map-gpc-conflict'; } );

				if( on ) ids.push( 'map-gpc-conflict' );

				if( ids.length ) slider.setAttribute( 'aria-describedby', ids.join( ' ' ) );
				else slider.removeAttribute( 'aria-describedby' );
			});
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//opens the preferences panel in place of the banner while the strict signal is on, a refusal is kept or the opt-out holds, on the opt-out tab when there is one
	openPanelForSignal: function( opener )
	{
		this.forgetOptOutCookies();

		if( !( map_optout_strict() || map_optout_holds() ) || this.isSplitPreview() || !this.settingsModal ) return false;

		MapLogger.log( 'MAP-GEO', 'strict signal → preferences panel instead of the banner' );

		var sale = ( typeof map_full_config !== 'undefined' && !!map_full_config && map_full_config.ccpa_optout_tab === true );

		return ( sale && this.openSettingsTab( 'map-privacy-ccpa-wrapper', opener ) ) || this.openSettingsPopup( opener );
	},

	//shows the banner again, as the widget does with no opt-out; false when there is none to show
	resurfaceBar: function()
	{
		try {
			if( !this.bar_elm || this.bar_resurface_ready !== true || this.isSplitPreview() || map_optout_holds() || map_optout_strict() ) return false;

			// the zone may still hide the banner
			if( MAP_SYS?.geo_enabled && !MAP_SYS?.geo_resolved ) return false;

			// with no choice stored the banner is already on its way, unless the zone hides it
			if( !MAP_Cookie.exists( MAP_ACCEPTED_ALL_COOKIE_NAME ) && !MAP_Cookie.exists( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) ) return ( MAP_SYS?.geo_eff_type !== 'noblock' );

			var that = this;
			var wait = Math.max( 0, ( this.bar_hide_until || 0 ) - Date.now() );

			setTimeout( async function() {
				// as toggleBar(): the advertising partners' summary first
				if( MAP_SYS.in_iab_context )
				{
					while( !MAP_SYS.map_document_load || ( typeof window.MAPIABTCF_brief_html_initted === 'function' && !window.MAPIABTCF_brief_html_initted() ) )
					{
						await new Promise( resolve => setTimeout( resolve, 10 ) );
					}
				}

				that.dispatchConsentEvents( 'myagileprivacy_resurface' );
				that.bar_elm.dispatchEvent( new CustomEvent( 'triggerShowAgainDisplay' ) );
			}, wait );

			return true;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//withdraws an implicit consent: no choice is left and the banner asks again
	revokeImplicitConsent: function()
	{
		return map_cookie_gesture( 'plain', () => {
		var that = this;

		try {
			MapLogger.log( 'MAP-GEO', 'implicit consent outside a no-block zone → withdrawn' );

			[ [ MAP_SYS.starting_cconsent, 'updateClarityConsent' ], [ MAP_SYS.starting_mconsent, 'updateMicrosoftConsent' ] ].forEach( function( pair ) {
				if( pair[0] && typeof pair[0] === 'object' )
				{
					Object.keys( pair[0] ).forEach( function( k ) { that[ pair[1] ]( k, pair[0][k], true, true ); } );
				}
			});

			var def = ( MAP_SYS?.cmode_v2_implementation_type === 'native' && map_full_config?.cmode_v2_default_consent_obj && typeof map_full_config.cmode_v2_default_consent_obj === 'object' ) ?
				map_full_config.cmode_v2_default_consent_obj : that.googleConsentForAll( 'denied' );

			// sent even when unchanged: an earlier restore may have granted
			if( MAP_SYS?.cmode_v2 && def && Object.keys( def ).length ) that.updateGoogleConsentbyObj( { ...( MAP_SYS.current_gconsent || {} ), ...def }, true, true );

			var mine = new RegExp( '^map_cookie_(?:\\d+|_c\\d+)' + String( MAP_POSTFIX || '' ).replace( /[^\w]/g, '\\$&' ) + '$' );
			var list = ( typeof MAP_Cookie.getCookieNameList === 'function' ) ? MAP_Cookie.getCookieNameList() : [];

			list.forEach( function( name ) { if( mine.test( name ) ) that.dropCookie( name ); } );

			var uuid_kept = that.userUuidKept();

			[ MAP_ACCEPTED_ALL_COOKIE_NAME, MAP_ACCEPTED_SOMETHING_COOKIE_NAME, MAP_USER_UUID, MAP_LAST_CONSENT_MODIFY_DATE, map_implicit_consent_name() ].forEach( function( name ) {
				if( name === MAP_USER_UUID && uuid_kept ) return;
				if( MAP_Cookie.exists( name ) ) that.dropCookie( name );
			});

			if( !uuid_kept ) MAP_SYS.user_uuid = null;
			MAP_SYS.last_consent_modify_date = null;

			that.settingsModal.querySelectorAll( '.map-user-preference-checkbox, .map-consent-mode-preference-checkbox' ).forEach( function( elem ) {
				elem.value = '0';
				MAP.mapSyncSlider( elem );
			});

			if( typeof window.CookieShield?.resetAcceptedAllCache === 'function' ) window.CookieShield.resetAcceptedAllCache();

			that.updateSomeConsentGivenStatus();

			return true;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
		} );
	},

	//true when the browser privacy code stays without a choice: a privacy request made, or the opt-out tab offered
	userUuidKept: function()
	{
		var r = map_optout_read();

		return r.optout !== null || r.wd !== null || r.ex.length > 0 || r.limit !== null || r.limit_wd !== null ||
			r.prof !== null || r.prof_wd !== null ||
			( typeof map_full_config !== 'undefined' && !!map_full_config && map_full_config.ccpa_tab === true );
	},

	//moves the browser privacy code to its name without the reset suffix, once
	migrateUserUuid: function()
	{
		var that = this;

		try {
			var uuid = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
			var postfix = ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '';

			[ postfix, that.legacyResetPostfix() ].forEach( function( s ) {
				if( !s ) return;

				var name = 'map_user_uuid' + s;
				var value = MAP_Cookie.read( name );

				if( value === null ) return;

				if( !MAP_Cookie.exists( MAP_USER_UUID ) && typeof value === 'string' && uuid.test( value ) )
				{
					MAP_Cookie.set( MAP_USER_UUID, value, MAP_SYS.map_cookie_expire );
					that.userUuidWritten();
				}

				that.dropCookie( name );
			});
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//the browser privacy code written from the script
	userUuidWritten: function()
	{
		return map_cookie_gesture( 'plain', () => {
		var r = map_optout_read();

		if( this.isSplitPreview() || ( r.optout === null && r.wd === null && r.limit === null && r.limit_wd === null && r.prof === null && r.prof_wd === null ) ) return;

		if( MAP_Cookie.exists( map_ccpa_name( 'renew' ) ) ) this.dropCookie( map_ccpa_name( 'renew' ) );

		this.renewOptOut( false );
		} );
	},

	//true when a positive choice sits next to the opt-out outside its exceptions, or the stored refusal is missing
	optoutNeedsRefusal: function()
	{
		try {
			if( MAP_Cookie.read( MAP_ACCEPTED_ALL_COOKIE_NAME ) !== '-1' || MAP_Cookie.read( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) !== '-1' ) return true;

			var found = false;

			this.settingsModal.querySelectorAll( '.map-user-preference-checkbox' ).forEach( function( elem ) {
				var id = elem.getAttribute( 'data-cookie-baseindex' );

				if( MAP_Cookie.read( 'map_cookie_' + id + MAP_POSTFIX ) === '1' && !map_optout_excepted( 'c' + id ) ) found = true;
			});

			return found;
		}
		catch( error )
		{
			console.error( error );
			return true;
		}
	},

	//dispatches a privacy request event on window, never to Google
	emitOptOutEvent: function( name, detail )
	{
		try {
			window.dispatchEvent( new CustomEvent( name, { detail: detail || {} } ) );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//writes (or removes, with null) a privacy request cookie
	writeOptOutCookie: function( key, value, first )
	{
		return map_cookie_gesture( 'plain', () => {
		try {
			var patterns = {
				optout: /^\d{9,11}\.\d{9,11}$/,
				wd: /^\d{9,11}$/,
				ex: /^[cg][a-z0-9_]{1,40}(\.[cg][a-z0-9_]{1,40}){0,49}$/,
				limit: /^\d{9,11}$/,
				limit_wd: /^\d{9,11}$/,
				prof: /^\d{9,11}$/,
				prof_wd: /^\d{9,11}$/,
				refusal: /^\d{9,11}(\.r)?$/,
				reapply: /^\d{9,11}$/
			};

			if( !patterns[ key ] || this.isSplitPreview() ) return false;

			var name = map_ccpa_name( key );

			if( value === null )
			{
				if( !MAP_Cookie.exists( name ) ) return false;

				this.dropCookie( name );
			}
			else
			{
				value = String( value );

				if( !patterns[ key ].test( value ) || MAP_Cookie.read( name ) === value ) return false;

				MAP_Cookie.set( name, value, MAP_SYS.ccpa_cookie_expire );
			}

			if( MAP_Cookie.exists( map_ccpa_name( 'renew' ) ) ) this.dropCookie( map_ccpa_name( 'renew' ) );

			// the server dates with its own clock only the name just written
			this.renewOptOut( ( first === true && value !== null ) ? key : false );

			return true;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
		} );
	},

	//seconds since the epoch
	nowSeconds: function()
	{
		return Math.floor( Date.now() / 1000 );
	},

	//writes a new opt-out mark: the withdrawal and the exceptions go
	writeOptOutMark: function( source )
	{
		var now = this.nowSeconds();

		this.writeOptOutCookie( 'ex', null );
		this.writeOptOutCookie( 'wd', null );
		this.writeOptOutCookie( 'optout', now + '.' + now, true );

		this.emitOptOutEvent( 'myagileprivacy_optout_applied', { source: source } );
	},

	//a refusal from the banner stays where the site may not ask again, for visitors located in the United States, or for all without geolocation
	keepBannerRefusal: function()
	{
		try {
			if( this.isSplitPreview() || map_optout_holds() ) return false;
			if( MAP_SYS?.geo_enabled && map_geo_resolved_country() !== 'us' ) return false;
			if( !map_refusal_keep_on() ) return false;

			if( !map_refusal_kept() ) this.ccpa_refusal_requested = false;

			// never at or before a withdrawal, whatever the browser clock says
			var wd = map_optout_read().wd;
			var now = this.nowSeconds();

			if( typeof wd === 'number' && isFinite( wd ) ) now = Math.max( now, wd + 1 );

			return this.writeOptOutCookie( 'refusal', map_refusal_value( now ).next, true );
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//a refusal from the banner where the site does not keep it as a request: kept only to be applied again
	keepBannerReapply: function()
	{
		try {
			if( map_refusal_keep_on() ) return false;

			return this.keepReapply() > 0;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//a refusal kept only to be applied again, for the visitor of the US zone without blocking, never over a refusal that already holds: the seconds written, or 0
	keepReapply: function()
	{
		try {
			if( this.isSplitPreview() ) return 0;

			this.forgetOptOutCookies();

			if( map_optout_holds() || !map_reapply_keep_on() || !map_us_noblock_visitor() || map_refusal_reapply() ) return 0;

			// later than a withdrawal of the opt-out, whatever the clock of the browser
			var floor = map_optout_read().wd;
			var now = this.nowSeconds();

			if( typeof floor === 'number' && isFinite( floor ) ) now = Math.max( now, floor + 1 );

			if( !this.writeOptOutCookie( 'reapply', String( now ), true ) ) return 0;

			// written after an acceptance dropped the earlier one: the renewal that answers now leaves it
			this.ccpa_reapply_dropped = false;

			return now;
		}
		catch( error )
		{
			console.error( error );
			return 0;
		}
	},

	//the refusal recorded for the signal, in the US zone without blocking: kept only to be applied again
	keepSignalReapply: function()
	{
		try {
			if( !map_gpc_active() ) return false;
			if( MAP_Cookie.read( MAP_ACCEPTED_ALL_COOKIE_NAME ) !== '-1' || MAP_Cookie.read( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) !== '-1' ) return false;

			return this.keepReapply() > 0;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//after a gesture in the panel: at the passage to everything off a request where the site keeps refusals, otherwise a refusal only applied again, also when something stays on; everything back on drops it
	keepPanelRefusal: function( passage, fresh, iabGesture, act )
	{
		var that = this;

		try {
			// accepting never records a refusal
			if( that.isSplitPreview() || act === 'accept' ) return;

			that.forgetOptOutCookies();

			if( passage === true )
			{
				var keep = map_refusal_keep_on();

				// with the letter already there, only with no request and no signal: a gesture that turns something off, or a refusal applied again in the zone
				var due = fresh === true || ( keep && !map_gpc_active() && !map_refusal_value().date && ( act === 'off' || map_reapply_holds( map_us_noblock_visitor() ) ) );

				if( due && keep )
				{
					if( that.keepBannerRefusal() )
					{
						// the panel stays open: its status and the advertising switches follow the request at once
						that.updateOptOutStatus( iabGesture === true );
						that.syncIabOptOutLock();
						that.emitOptOutEvent( 'myagileprivacy_refusal_recorded', { source: 'panel' } );
					}
				}
				else if( due ) that.keepReapply();
			}
			else if( act === 'off' && that.hasPositiveChoice( iabGesture === true ) )
			{
				that.keepReapply();
			}

			// last, after every write of the gesture
			if( act === 'on' && that.reapplyAllOn() ) that.dropReapply();
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//once per browser, keeps a refusal of everything recorded before the update: as a request where the site had a law at the update and keeps refusals, otherwise only to be applied again
	adoptStoredRefusal: function()
	{
		try {
			if( this.isSplitPreview() ) return false;

			if( map_cookie_on() ) return map_cookie_adopt_record();

			var key = 'map_us_refusal_adopted';
			var store = null;

			try {
				store = window.localStorage;

				if( store && store.getItem( key ) !== null ) return false;
			}
			catch( e )
			{
				store = null;
			}

			// a complete evaluation: zone known, a shield that reads the refusal, and the time of the update
			var cfg = ( typeof map_full_config !== 'undefined' && !!map_full_config ) ? map_full_config : null;
			var before = cfg ? cfg.us_refusal_adopt_before : 0;
			var law = cfg && cfg.us_refusal_adopt_request === true && map_refusal_keep_on();

			if( typeof before !== 'number' || !( before > 0 ) ) return false;
			if( MAP_SYS?.geo_enabled && !MAP_SYS.geo_resolved ) return false;

			// a refusal only applied again needs the US zone without blocking, read by the shield as well
			if( !law && !map_reapply_keep_on() ) return false;
			if( !law && map_geo_resolved_country() === 'us' && !map_us_noblock_visitor() ) return false;

			var done = 0;
			var mark = '0';
			var r = map_optout_read();
			var postfix = ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '';
			var date = NaN;

			[ MAP_LAST_CONSENT_MODIFY_DATE, 'map_last_c_m_date', 'map_last_c_m_date' + postfix ].forEach( function( n ) {
				var t = Date.parse( MAP_Cookie.read( n ) || '' );

				if( isFinite( t ) && !( t <= date ) ) date = t;
			});

			if( MAP_Cookie.read( MAP_ACCEPTED_ALL_COOKIE_NAME ) === '-1' && MAP_Cookie.read( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) === '-1' &&
				r.optout === null && r.wd === null && !r.ex.length && r.limit === null && r.limit_wd === null && r.prof === null && r.prof_wd === null &&
				!MAP_Cookie.exists( map_ccpa_name( 'refusal' ) ) && !MAP_Cookie.exists( map_ccpa_name( 'reapply' ) ) &&
				!map_gpc_active() && !map_optout_holds() &&
				!( MAP_SYS?.geo_enabled && map_geo_resolved_country() !== 'us' ) &&
				isFinite( date ) && date < before * 1000 )
			{
				if( law )
				{
					done = this.nowSeconds();
					mark = String( done );

					this.ccpa_refusal_requested = false;

					// a write that did not go through is tried again on a later page
					if( !this.writeOptOutCookie( 'refusal', String( done ), true ) ) return false;
				}
				else
				{
					done = this.keepReapply();

					if( !done ) return false;

					// a mark the archive never reads as a request
					mark = String( done ) + '.a';
				}
			}

			try {
				if( store ) store.setItem( key, mark );
			}
			catch( e ) {}

			return done > 0;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//writes a kept refusal again with the current date
	touchKeptRefusal: function()
	{
		try {
			this.forgetOptOutCookies();

			if( this.isSplitPreview() || !map_refusal_kept() ) return false;

			var now = this.nowSeconds();
			var r = map_refusal_value( now );

			if( now - r.date < 86400 ) return false;

			return this.writeOptOutCookie( 'refusal', r.next, true );
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//marks the kept refusal with the request just queued
	markRefusalRequest: function()
	{
		return map_cookie_gesture( 'plain', () => {
		try {
			this.forgetOptOutCookies();

			if( this.isSplitPreview() || !map_refusal_honored() || !map_shield_refusal_ready() ) return false;

			var r = map_refusal_value();

			if( !r.date ) return false;

			this.ccpa_refusal_requested = true;

			if( !r.marked ) this.writeOptOutCookie( 'refusal', r.raw + '.r' );

			this.updateOptOutStatus();

			return true;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
		} );
	},

	//puts the request mark back when a renewal has written the refusal without it
	keepRefusalRequest: function()
	{
		return map_cookie_gesture( 'plain', () => {
		try {
			if( this.ccpa_refusal_requested !== true || this.isSplitPreview() || !map_refusal_kept() ) return;

			var r = map_refusal_value();

			// once per value on a page: a copy the script cannot clean would come back at every answer
			if( !r.date || r.marked || this.ccpa_refusal_put === r.raw ) return;

			this.ccpa_refusal_put = r.raw;
			this.writeOptOutCookie( 'refusal', r.raw + '.r' );
		}
		catch( error )
		{
			console.error( error );
		}
		} );
	},

	//a positive choice clears a kept refusal that no longer counts, so that it cannot void that choice later
	dropInertRefusal: function()
	{
		try {
			if( this.isSplitPreview() ) return;

			this.forgetOptOutCookies();

			if( !MAP_Cookie.exists( map_ccpa_name( 'refusal' ) ) || map_refusal_kept() ) return;

			// with the setting on the page only an explicit acceptance drops it
			if( map_reapply_keep_set() ) return;

			// kept until the shield on the page reads it
			if( typeof map_full_config !== 'undefined' && !!map_full_config && map_full_config.us_refusal_keep === true && !map_shield_refusal_ready() ) return;

			// a renewal already on its way may write it back: checked again when it answers
			this.ccpa_refusal_dropped = true;
			this.ccpa_refusal_requested = false;

			this.writeOptOutCookie( 'refusal', null );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//an explicit acceptance drops the refusal kept only to be applied again and, with the setting on the page, a request that no longer counts; which: 'reapply' or 'refusal' for one of the two
	dropReapply: function( which )
	{
		try {
			if( this.isSplitPreview() ) return false;

			this.forgetOptOutCookies();

			var dropped = false;

			// a renewal already on its way may write them back: dropped again when it answers
			if( which !== 'refusal' && MAP_Cookie.exists( map_ccpa_name( 'reapply' ) ) )
			{
				this.ccpa_reapply_dropped = true;
				dropped = this.writeOptOutCookie( 'reapply', null ) || dropped;
			}

			if( which !== 'reapply' && map_reapply_keep_set() && MAP_Cookie.exists( map_ccpa_name( 'refusal' ) ) && !map_refusal_kept() )
			{
				this.ccpa_reapply_refusal_dropped = true;
				this.ccpa_refusal_requested = false;
				dropped = this.writeOptOutCookie( 'refusal', null ) || dropped;
			}

			return dropped;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//true when everything the panel can turn on is on: every service, every consent mode switch and, with the advertising module, every partner «accept all» turns on
	reapplyAllOn: function()
	{
		var that = this;

		try {
			if( !that.settingsModal ) return false;

			var on = true;

			that.settingsModal.querySelectorAll( '.map-user-preference-checkbox' ).forEach( function( elem ) {
				if( MAP_Cookie.read( 'map_cookie_' + elem.getAttribute( 'data-cookie-baseindex' ) + MAP_POSTFIX ) !== '1' ) on = false;
			});

			that.settingsModal.querySelectorAll( '.map-consent-mode-preference-checkbox' ).forEach( function( elem ) {
				if( elem.value !== '1' ) on = false;
			});

			// the partners count whenever the module is on the page, and are not known until it draws them
			var iab = typeof map_full_config !== 'undefined' && !!map_full_config && !!map_full_config.load_iab_tcf && typeof window.MAPIABTCF_updateConsent === 'function';

			if( iab )
			{
				if( !( typeof MAP_SYS !== 'undefined' && MAP_SYS && MAP_SYS.iab_full_init_done === true ) ) return false;

				that.settingsModal.querySelectorAll( '.map-user-iab-preference-checkbox' ).forEach( function( elem ) {
					if( that.iabAcceptAllTouches( elem ) && elem.value !== '1' ) on = false;
				});
			}

			return on;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//after an «accept all» of the partners is saved: with no later gesture and no signal, everything back on drops the refusal kept only to be applied again
	reapplyAfterIabAccept: function( saved, gesture )
	{
		try {
			if( saved !== true || this.iab_gesture !== gesture || map_gpc_active() ) return false;
			if( !this.reapplyAllOn() ) return false;

			return this.dropReapply();
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//drops the privacy request cookies from the page cache: another tab or the server may have changed them
	forgetOptOutCookies: function()
	{
		try {
			if( !MAP_Cookie._cookie_cache ) return;

			[ 'optout', 'wd', 'ex', 'limit', 'limit_wd', 'prof', 'prof_wd', 'refusal', 'reapply', 'renew' ].forEach( function( k ) {
				delete MAP_Cookie._cookie_cache[ map_ccpa_name( k ) ];
			});
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//records the answer to a consent request under the opt-out: the second date of the mark
	touchOptOutMark: function()
	{
		return map_cookie_gesture( 'plain', () => {
		this.forgetOptOutCookies();

		var r = map_optout_read();

		if( r.optout === null || !map_optout_holds() ) return;

		this.writeOptOutCookie( 'optout', r.optout + '.' + this.nowSeconds() );
		this.touchKeptRefusal();
		} );
	},

	//sets the exceptions under the opt-out, with an event for each token added or removed
	setOptOutExceptions: function( list )
	{
		var before = map_optout_read().ex;
		var after = list.filter( function( t, i ) { return /^[cg][a-z0-9_]{1,40}$/.test( t ) && list.indexOf( t ) === i; } ).slice( 0, 50 );
		var that = this;

		that.writeOptOutCookie( 'ex', after.length ? after.join( '.' ) : null );

		after.forEach( function( t ) { if( before.indexOf( t ) === -1 ) that.emitOptOutEvent( 'myagileprivacy_optout_exception', { action: 'grant', token: t } ); } );
		before.forEach( function( t ) { if( after.indexOf( t ) === -1 ) that.emitOptOutEvent( 'myagileprivacy_optout_exception', { action: 'revoke', token: t } ); } );
	},

	//drops in silence the exceptions whose service or key is no longer allowed
	pruneOptOutExceptions: function()
	{
		if( map_cookie_on() )
		{
			var pruned = map_cookie_rule( 'prune' );

			if( pruned ) map_cookie_write( pruned, null );

			return;
		}

		var list = map_optout_read().ex;
		var kept = list.filter( function( t ) { return map_optout_excepted( t ); } );

		if( kept.length !== list.length ) this.writeOptOutCookie( 'ex', kept.length ? kept.join( '.' ) : null );
	},

	//true when the privacy request cookies ask the server for a renewal
	optoutRenewDue: function()
	{
		var r = map_optout_read();

		// with the setting on the page also a refusal only applied again, or a request that no longer counts
		var reapply = map_reapply_keep_set() && ( map_reapply_value().date > 0 || map_refusal_value().date > 0 );

		return !MAP_Cookie.exists( map_ccpa_name( 'renew' ) ) &&
			( r.optout !== null || r.wd !== null || r.ex.length > 0 || r.limit !== null || r.limit_wd !== null || r.prof !== null || r.prof_wd !== null || map_refusal_kept() || reapply );
	},

	//asks the server to rewrite the privacy request cookies; calls made together go as one, with the names first written in any of them
	renewOptOut: function( first )
	{
		var that = this;

		if( that.isSplitPreview() ) return Promise.resolve( false );

		if( !Array.isArray( that.ccpa_renew_first ) ) that.ccpa_renew_first = [];

		if( typeof first === 'string' && /^(optout|wd|limit|limit_wd|prof|prof_wd|refusal|reapply)$/.test( first ) && that.ccpa_renew_first.indexOf( first ) === -1 ) that.ccpa_renew_first.push( first );

		if( !that.ccpa_renew_queued )
		{
			that.ccpa_renew_queued = ( that.ccpa_renew_running || Promise.resolve() ).then( function() {
				return new Promise( function( resolve ) { setTimeout( resolve, 0 ); } );
			}).then( function() {
				var f = that.ccpa_renew_first;

				that.ccpa_renew_first = [];
				that.ccpa_renew_queued = null;
				that.ccpa_renew_running = that.renewOptOutCall( f );

				return that.ccpa_renew_running;
			});
		}

		return that.ccpa_renew_queued;
	},

	//one renewal request
	renewOptOutCall: function( first )
	{
		try {
			var api = ( typeof map_ajax !== 'undefined' && map_ajax ) ? map_ajax : null;

			if( !api || !api.api_url || !api.api_token ) return Promise.resolve( false );

			if( map_optout_offhost( api.api_url ) )
			{
				MAP_Cookie.set( map_ccpa_name( 'renew' ), '1', MAP_SYS.ccpa_renew_expire );
				return Promise.resolve( false );
			}

			var names = Array.isArray( first ) ? first.filter( function( n ) { return /^(optout|wd|limit|limit_wd|prof|prof_wd|refusal|reapply)$/.test( n ); } ) : [];
			var body = 'action=map_optout_renew&map_api_token=' + encodeURIComponent( api.api_token ) +
				( names.length ? '&first=' + names.join( ',' ) : ( first === true ? '&first=1' : '' ) );

			var post = function( url ) {
				return fetch( url, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
					body: body
				}).then( function( response ) {
					if( !response.ok ) throw new Error( 'renew ' + response.status );

					return response.text();
				}).then( function( text ) {
					var answer = null;

					try {
						answer = JSON.parse( text );
					}
					catch( e )
					{
						answer = null;
					}

					// no cookie written: nothing to read again, the next page tries again
					if( !answer || answer.success !== true ) throw new Error( 'renew not written' );

					return true;
				});
			};

			var primary = MAP_Cookie.read( MAP_TRANSPORT_COOKIE_NAME ) ? Promise.reject( 'transport' ) : post( api.api_url );

			return primary.catch( function() {
				if( !api.ajax_url ) throw new Error( 'no fallback' );
				return post( api.ajax_url );
			}).then( function() {
				// the server rewrote the cookies: the page cache must read them again
				MAP.forgetOptOutCookies();

				// one more try per page
				if( MAP.ccpa_refusal_dropped === true )
				{
					MAP.ccpa_refusal_dropped = false;

					if( MAP.ccpa_refusal_redropped !== true )
					{
						MAP.ccpa_refusal_redropped = true;
						MAP.dropInertRefusal();
					}
				}

				// the same for what an explicit acceptance dropped, once per page, and only for what is still flagged
				var reapplyAgain = MAP.ccpa_reapply_dropped === true;
				var refusalAgain = MAP.ccpa_reapply_refusal_dropped === true;

				if( reapplyAgain || refusalAgain )
				{
					MAP.ccpa_reapply_dropped = false;
					MAP.ccpa_reapply_refusal_dropped = false;

					if( MAP.ccpa_reapply_redropped !== true )
					{
						MAP.ccpa_reapply_redropped = true;
						MAP.dropReapply( ( reapplyAgain && refusalAgain ) ? '' : ( reapplyAgain ? 'reapply' : 'refusal' ) );
					}
				}

				MAP.keepRefusalRequest();

				if( MAP_Cookie._cookie_cache ) delete MAP_Cookie._cookie_cache[ MAP_USER_UUID ];

				return true;
			}).catch( function() {
				// an answer may have written the cookies even without a readable body
				MAP.forgetOptOutCookies();
				MAP.keepRefusalRequest();

				return false;
			});
		}
		catch( error )
		{
			console.error( error );
			return Promise.resolve( false );
		}
	},

	//the promise, or false when it does not settle in time
	settleWithin: function( promise, ms )
	{
		return Promise.race( [ Promise.resolve( promise ).catch( function() { return false; } ), new Promise( function( resolve ) { setTimeout( function() { resolve( false ); }, ms ); } ) ] );
	},

	//reloads the page; the response to a form submission is reached again without resubmitting it
	reloadPage: function()
	{
		if( this.isPostMode() )
		{
			window.location.replace( window.location.href );
		}
		else
		{
			window.location.reload();
		}
	},

	//opt-out requested by the tab or the policy: refusal, mark, renewal and, when something ran, a reload
	applyOptOutRequest: function( source )
	{
		var that = this;

		try {
			if( that.isSplitPreview() || !that.settingsModal ) return;
			if( !( typeof map_full_config !== 'undefined' && !!map_full_config && map_full_config.ccpa_optout_tab === true ) ) return;

			var positive = that.hasPositiveChoice();
			var active = !!that.settingsModal.querySelector( '.map_cookie_description_wrapper._is_activated' );

			// the refusal and the request are one write
			map_cookie_gesture( 'whole', () => {
			that.updateLastConsentRecords();
			that.refuseImplicitConsent();
			that.reject_close();
			that.writeOptOutMark( ( source === 'policy' ) ? 'policy' : 'tab' );
			that.updateSomeConsentGivenStatus();
			that.syncIabOptOutLock();
			}, { unlisted: false } );

			var renewed = that.renewOptOut( false );

			if( !positive && !active ) return;

			var iab = ( typeof window.MAPIABTCF_ensureFullInit === 'function' ) ?
				Promise.resolve( window.MAPIABTCF_ensureFullInit() ).then( function() {
					if( typeof window.MAPIABTCF_denyAllConsent === 'function' ) return window.MAPIABTCF_denyAllConsent( true );
				}) : Promise.resolve();

			that.settleWithin( Promise.all( [ iab, renewed ] ), 1500 ).then( function() { that.reloadPage(); } );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//the confirmation block in the preferences panel, null with a panel served from an older cache
	getOptOutConfirm: function()
	{
		return this.settingsModal ? this.settingsModal.querySelector( '#map-ccpa-confirm' ) : null;
	},

	//true when the panel carries that confirmation
	hasOptOutConfirmVariant: function( variant )
	{
		var box = this.getOptOutConfirm();

		return !!( box && box.querySelector( '[data-map-ccpa-variant~="' + variant + '"]' ) );
	},

	//the banner asked again under the opt-out names what its two answers do
	labelBarForOptOut: function()
	{
		try {
			var box = this.getOptOutConfirm();

			if( !box || !this.hasOptOutConfirmVariant( 'all' ) ) return;

			var pairs = [ [ this.accept_button, box.getAttribute( 'data-map-ccpa-all-accept' ) ] ];

			( this.reject_button || [] ).forEach( function( button ) {
				if( !button.closest( '.map-closebutton-right' ) ) pairs.push( [ button, box.getAttribute( 'data-map-ccpa-all-keep' ) ] );
			});

			pairs.forEach( function( pair ) {
				var el = pair[0];

				if( !el || !pair[1] ) return;

				Array.prototype.slice.call( el.childNodes ).forEach( function( n ) { if( n.nodeType === 3 ) el.removeChild( n ); } );

				el.appendChild( document.createTextNode( pair[1] ) );
			});

			this.ccpa_bar_labelled = true;
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//the banner asked again over a kept refusal names what «Accept» does there
	labelBarForRefusal: function()
	{
		try {
			var box = this.getOptOutConfirm();
			var text = box ? box.getAttribute( 'data-map-refusal-review' ) : '';
			var el = this.accept_button;

			if( !text || !el ) return;

			Array.prototype.slice.call( el.childNodes ).forEach( function( n ) { if( n.nodeType === 3 ) el.removeChild( n ); } );

			el.appendChild( document.createTextNode( text ) );

			this.refusal_bar_labelled = true;
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//true while the confirmation is shown
	isOptOutConfirmOpen: function()
	{
		var box = this.getOptOutConfirm();

		return !!( box && !box.hidden );
	},

	//opens a confirmation variant ('withdraw', 'service', 'iab-vendor'...) in the panel; false when it cannot be shown
	openOptOutConfirm: function( variant, opts )
	{
		var that = this;

		try {
			opts = opts || {};

			var box = that.getOptOutConfirm();

			if( !box || that.isSplitPreview() ) return false;

			if( !that.isSettingsPopupOpen() )
			{
				if( that.bar_open && opts.closeBar === true ) that.hideBar();
				if( !that.openSettingsPopup( opts.opener ) ) return false;

				that.ccpa_confirm_opened_panel = true;
			}
			else
			{
				that.ccpa_confirm_opened_panel = false;
			}

			var gpc = ( typeof navigator !== 'undefined' && navigator.globalPrivacyControl === true );

			box.querySelectorAll( '[data-map-ccpa-variant]' ).forEach( function( el ) {
				el.hidden = el.getAttribute( 'data-map-ccpa-variant' ).split( ' ' ).indexOf( variant ) === -1;
			});

			box.querySelectorAll( '.map-ccpa-confirm-gpc' ).forEach( function( el ) { el.hidden = el.hidden || !gpc; } );

			box.querySelectorAll( '.map-ccpa-confirm-service' ).forEach( function( el ) { el.textContent = opts.service || ''; } );

			// one detail paragraph: the tab when it can be reached, the privacy settings otherwise; none when the site cannot offer the consent
			var label = that.optOutTabLabel();
			var described = [];
			var detailsOff = map_optout_flows_unavailable();

			box.querySelectorAll( '.map-ccpa-confirm-details' ).forEach( function( el ) {
				var kind = el.getAttribute( 'data-map-ccpa-details' );

				if( detailsOff ) el.hidden = true;
				if( !el.hidden && kind ) el.hidden = ( kind === 'tab' ) !== ( label !== '' );
				if( !el.hidden ) el.hidden = !that.fillOptOutTabName( el, label );
				if( !el.hidden && el.id ) described.push( el.id );
			});

			// the rest of the text of the question, before the other notes
			var lead = [];

			box.querySelectorAll( '.map-ccpa-confirm-full' ).forEach( function( el ) {
				if( !el.hidden && el.id ) lead.push( el.id );
			});

			described = lead.concat( described );

			// «accept all» of the advertising partners leaves precise geolocation out where its note says so
			if( ( variant === 'iab-all' || variant === 'iab-all-full' ) && that.iab_sf1_all_note && !that.iab_sf1_all_note.hidden ) described.push( 'map-iab-sf1-all-note' );

			[ box, box.querySelector( '.map-ccpa-confirm-question' ) ].forEach( function( el ) {
				if( !el ) return;

				if( described.length ) el.setAttribute( 'aria-describedby', described.join( ' ' ) );
				else el.removeAttribute( 'aria-describedby' );
			});

			var error = box.querySelector( '.map-ccpa-confirm-error' );

			if( error ) error.textContent = '';

			box.querySelectorAll( 'button' ).forEach( function( b ) { b.disabled = false; } );

			that.ccpa_confirm = { variant: variant, opts: opts, opener: opts.opener || document.activeElement };

			that.placeOptOutConfirm( box, that.ccpa_confirm.opener );

			box.hidden = false;

			var question = box.querySelector( '.map-ccpa-confirm-question' );

			if( question ) question.focus();

			return true;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//name of the opt-out tab, '' when the panel has none, it is dormant or it has no opt-out section
	optOutTabLabel: function()
	{
		if( !( typeof map_full_config !== 'undefined' && !!map_full_config && map_full_config.ccpa_optout_tab === true ) ) return '';

		var link = this.settingsModal ? this.settingsModal.querySelector( '#map-privacy-ccpa-wrapper-tab' ) : null;

		return ( link && !this.isSettingsTabDormant( link ) ) ? ( link.textContent || '' ).trim() : '';
	},

	//fills the tab name in the text of a paragraph; without a name keeps the sentences before it, false when none is left
	fillOptOutTabName: function( el, label )
	{
		var that = this;
		var ok = true;

		if( !that.ccpa_tab_tpl ) that.ccpa_tab_tpl = new WeakMap();

		Array.prototype.slice.call( el.childNodes ).forEach( function( node ) {
			if( node.nodeType !== 3 ) return;

			if( !that.ccpa_tab_tpl.has( node ) ) that.ccpa_tab_tpl.set( node, node.nodeValue );

			var tpl = that.ccpa_tab_tpl.get( node );
			var at = tpl.indexOf( '{tab}' );

			if( at === -1 ) return;

			if( label !== '' )
			{
				node.nodeValue = tpl.split( '{tab}' ).join( label );
				return;
			}

			var cut = tpl.lastIndexOf( '. ', at );

			if( cut >= 0 ) node.nodeValue = tpl.slice( 0, cut + 1 );
			else ok = false;
		});

		return ok;
	},

	//opens the notice that a consent cannot be given here; true when the switch must stay as it is
	openOptOutUnavailable: function( target )
	{
		if( this.hasOptOutConfirmVariant( 'unavailable' ) ) this.openOptOutConfirm( 'unavailable', target );

		return true;
	},

	//puts the confirmation under the tab buttons that asked for it, otherwise back on top of the panel
	placeOptOutConfirm: function( box, opener )
	{
		// a placeholder keeps the place on top of the panel
		if( !this.ccpa_confirm_home && box.parentNode )
		{
			this.ccpa_confirm_home = document.createComment( 'map-ccpa-confirm' );
			box.parentNode.insertBefore( this.ccpa_confirm_home, box );
		}

		var anchor = ( opener && opener.nodeType === 1 && typeof opener.closest === 'function' && this.settingsModal.contains( opener ) ) ? opener.closest( '.map-ccpa-actions' ) : null;

		// the bundle rewrites the advertising pane: the confirmation never goes inside it
		if( anchor && anchor.closest( '#map-privacy-iab-tcf-wrapper' ) ) anchor = null;

		if( anchor && anchor.parentNode )
		{
			anchor.parentNode.insertBefore( box, anchor.nextSibling );
			return;
		}

		var home = this.ccpa_confirm_home;

		if( home && home.parentNode && home.nextSibling !== box ) home.parentNode.insertBefore( box, home.nextSibling );
	},

	//closes the confirmation; the focus goes back to whoever opened it
	closeOptOutConfirm: function( focusBack )
	{
		var box = this.getOptOutConfirm();
		var state = this.ccpa_confirm;

		this.ccpa_confirm = null;

		if( box ) box.hidden = true;

		if( focusBack !== false && state && state.opener && state.opener.isConnected && typeof state.opener.focus === 'function' &&
			state.opener.getClientRects().length > 0 )
		{
			state.opener.focus();
		}

		return state;
	},

	//binds the two buttons of the confirmation, once
	bindOptOutConfirm: function()
	{
		var that = this;
		var box = that.getOptOutConfirm();

		if( !box || box.getAttribute( 'data-map-bound' ) === '1' ) return;

		box.setAttribute( 'data-map-bound', '1' );

		box.addEventListener( 'click', function( e ) {
			var button = ( e.target && e.target.closest ) ? e.target.closest( 'button' ) : null;

			if( !button || !box.contains( button ) || !that.ccpa_confirm ) return;

			e.preventDefault();
			e.stopImmediatePropagation();

			if( button.classList.contains( 'map-ccpa-confirm-yes' ) ) that.confirmOptOutYes();
			else if( button.classList.contains( 'map-ccpa-confirm-no' ) ) that.confirmOptOutNo();
		});
	},

	//«No»: nothing changes
	confirmOptOutNo: function()
	{
		var that = this;
		var iab = !!( that.ccpa_confirm && /^iab-/.test( that.ccpa_confirm.variant ) );
		var state = that.closeOptOutConfirm( !iab );

		if( !state ) return;

		if( iab )
		{
			that.focusIabOpener( state.opts );
			return;
		}

		if( that.ccpa_confirm_opened_panel && ( state.opts.fromContent === true || state.variant === 'all' ) ) that.closeSettingsPopup( 'close' );
	},

	//«Yes»: carries on the action that opened the confirmation
	confirmOptOutYes: function()
	{
		var that = this;
		var state = that.ccpa_confirm;

		if( !state ) return;

		that.forgetOptOutCookies();

		// advertising partners under the signal: only the action asked for, never a withdrawal
		if( /^iab-/.test( state.variant ) )
		{
			that.closeOptOutConfirm( false );

			if( that.iabSignalScope() ) that.grantIabAfterConfirm( state );

			that.focusIabOpener( state.opts );
			return;
		}

		if( state.variant === 'unavailable' )
		{
			that.closeOptOutConfirm( true );
			return;
		}

		// the signal honoured without a mark: the service is turned on as a consent despite the signal
		if( !map_optout_holds() && state.variant === 'service' && ( map_optout_strict() || map_refusal_reactivation() ) && state.opts.input )
		{
			that.closeOptOutConfirm( true );

			that.ccpa_signal_granting = state.opts.input;

			try {
				state.opts.input.value = '1';
				MAP.mapSyncSlider( state.opts.input );
				state.opts.input.dispatchEvent( new CustomEvent( 'map:toggle', { bubbles: true } ) );
			}
			finally
			{
				that.ccpa_signal_granting = null;
			}

			return;
		}

		if( !map_optout_holds() )
		{
			that.closeOptOutConfirm( true );
			return;
		}

		if( state.variant === 'all' )
		{
			that.withdrawOptOut( true );
			return;
		}

		if( state.variant === 'service' )
		{
			// no room for one more exception: the question stays open, says so, and nothing changes
			if( !that.optoutExceptionRoom( state.opts ) )
			{
				var box = that.getOptOutConfirm();
				var error = box ? box.querySelector( '.map-ccpa-confirm-error' ) : null;

				if( error ) error.textContent = box.getAttribute( 'data-map-ccpa-limit' ) || '';

				return;
			}

			that.closeOptOutConfirm( true );
			that.grantOptOutException( state.opts );

			if( that.ccpa_confirm_opened_panel && state.opts.fromContent === true ) that.closeSettingsPopup( 'close' );

			return;
		}

		that.withdrawOptOut();
	},

	//service or Consent Mode key behind a switch or a blocked content: token, label, cookie
	optoutTarget: function( input )
	{
		if( !input ) return null;

		var slider = input.nextElementSibling;
		var label = ( slider && slider.getAttribute ) ? ( slider.getAttribute( 'aria-label' ) || '' ) : '';

		if( input.classList.contains( 'map-user-preference-checkbox' ) )
		{
			var id = input.getAttribute( 'data-cookie-baseindex' );

			if( !id || !/^[a-z0-9_]{1,40}$/.test( id ) ) return null;

			return { kind: 'service', token: 'c' + id, service: label, input: input, cookieName: 'map_cookie_' + id + MAP_POSTFIX };
		}

		if( input.classList.contains( 'map-consent-mode-preference-checkbox' ) )
		{
			var key = input.getAttribute( 'data-consent-key' );

			if( !key || !/^[a-z0-9_]{1,40}$/.test( key ) ) return null;

			return { kind: 'key', token: 'g' + key, service: label, input: input, key: key };
		}

		return null;
	},

	//true when a switch must not change by itself under the opt-out: advertising partners are locked, turning a service on asks first
	optoutToggleGuard: function( input, opener )
	{
		try {
			if( this.iabSf1Blocked( input, false ) ) return true;

			if( !input || this.isSplitPreview() ) return false;

			this.forgetOptOutCookies();

			if( !map_optout_holds() ) return this.signalToggleGuard( input, opener, false );

			if( input.classList.contains( 'map-user-iab-preference-checkbox' ) ) return true;

			if( input.value === '1' ) return false;

			var target = this.optoutTarget( input );

			if( map_optout_consent_flows_off() )
			{
				target = target || {};
				target.opener = opener;

				return this.openOptOutUnavailable( target );
			}

			if( !target ) return false;

			target.opener = opener;

			this.openOptOutConfirm( 'service', target );

			return true;
		}
		catch( error )
		{
			console.error( error );
			return true;
		}
	},

	//with the signal honoured and no mark, turning a service on asks a separate confirmation first; toggled: the switch already moved
	signalToggleGuard: function( input, opener, toggled )
	{
		map_forget_choice_cookies();

		if( !map_optout_strict() && !map_refusal_reactivation() ) return false;

		if( input.classList.contains( 'map-user-iab-preference-checkbox' ) ) return this.iabSignalGuard( input, opener, toggled );

		if( this.ccpa_signal_granting === input ) return false;

		if( ( toggled ? input.value !== '1' : input.value === '1' ) ) return false;

		if( map_optout_consent_flows_off() )
		{
			var off = this.optoutTarget( input ) || {};

			off.opener = opener;

			this.openOptOutUnavailable( off );

			if( toggled )
			{
				input.value = '0';
				MAP.mapSyncSlider( input );
			}

			return true;
		}

		if( !this.hasOptOutConfirmVariant( 'service' ) ) return false;

		var target = this.optoutTarget( input );

		if( !target ) return false;

		target.opener = opener;

		if( !this.openOptOutConfirm( 'service', target ) ) return false;

		if( toggled )
		{
			input.value = '0';
			MAP.mapSyncSlider( input );
		}

		return true;
	},

	//true when advertising partners can be turned on only through a confirmation: the signal honoured without a mark
	iabSignalScope: function()
	{
		return !this.isSplitPreview() && ( map_optout_strict() || map_refusal_reactivation() ) && !map_optout_holds();
	},

	//true when «accept all» confirmed now turns the advertising partners on as without a refusal
	iabAllFull: function()
	{
		try {
			if( !this.iabSignalScope() || map_gpc_active() || this.iabAcceptOneByOne() ) return false;
			if( typeof window.MAPIABTCF_acceptAllConsent !== 'function' ) return false;

			var zone = map_geo_resolved_country();

			// a zone not known yet, or not known at all, keeps the narrower confirmation
			if( MAP_SYS.geo_enabled && ( zone === '' || zone === 'unknown' || zone === 't1' ) ) return false;

			var box = this.getOptOutConfirm();
			var question = box ? box.querySelector( '.map-ccpa-confirm-question' ) : null;
			var text = question ? question.querySelector( '[data-map-ccpa-variant~="iab-all-full"]' ) : null;

			return !!text && ( text.textContent || '' ).trim() !== '';
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//the note above the Google providers outside the framework when «accept all» turns them on; null with a panel printed without it
	iabGoogleFullNote: function()
	{
		if( !this.ccpa_iab_google_full_note && this.settingsModal ) this.ccpa_iab_google_full_note = this.settingsModal.querySelector( '#map-ccpa-iab-google-full-note' );

		return this.ccpa_iab_google_full_note || null;
	},

	//true when the advertising module holds a saved choice that grants something, with no «accept all» still waiting for the vendor list
	iabAcceptSaved: function()
	{
		try {
			return typeof window.MAPIABTCF_getSomePositiveConsentStatus === 'function' && window.MAPIABTCF_getSomePositiveConsentStatus() === true &&
				!( typeof MAP_SYS !== 'undefined' && MAP_SYS && MAP_SYS.iab_pending_consent === 'accept' );
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//the mark of an «accept all» of the advertising partners given without the signal, kept apart from the consent marks: its date and the Google signals it turned on
	writeIabOptin: function( keys )
	{
		try {
			var letters = { ad_storage: 's', ad_user_data: 'd', ad_personalization: 'p' };
			// the signals an earlier «accept all» turned on and still granted stay its own
			var held = map_iab_optin_keys().filter( function( k ) { return ( MAP_SYS.current_gconsent || {} )[ k ] === 'granted'; } );
			var all = ( keys || [] ).concat( held );
			var owned = Object.keys( letters ).filter( function( k ) { return all.indexOf( k ) !== -1; } ).map( function( k ) { return letters[ k ]; } ).join( '' );

			MAP_Cookie.set( map_iab_optin_name(), ( MAP_Cookie.read( MAP_LAST_CONSENT_MODIFY_DATE ) || String( Date.now() ) ) + '~' + owned, MAP_SYS.map_cookie_expire );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//a Google signal set by hand after an «accept all» is no longer the one the signal would set aside
	releaseIabOptinKey: function( key )
	{
		try {
			var name = map_iab_optin_name();
			var v = MAP_Cookie.read( name );
			var letter = { ad_storage: 's', ad_user_data: 'd', ad_personalization: 'p' }[ key ];

			if( !letter || typeof v !== 'string' || v.indexOf( '~' ) === -1 ) return;

			var at = v.lastIndexOf( '~' );
			var next = v.slice( 0, at + 1 ) + v.slice( at + 1 ).split( letter ).join( '' );

			if( next !== v ) MAP_Cookie.set( name, next, MAP_SYS.map_cookie_expire );

			var inputs = this.settingsModal ? Array.prototype.slice.call( this.settingsModal.querySelectorAll( '.map-user-iab-preference-checkbox' ) ) : [];
			var partnerOn = inputs.some( function( elem ) { return elem.value === '1'; } );

			// no signal of its own and no partner on, as the written switches show: nothing remains of the «accept all»; without them it stays
			if( next.slice( at + 1 ) === '' && inputs.length > 0 && !partnerOn ) this.dropIabOptinSettled();
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//undoes an «accept all» of the advertising partners that the signal now honoured sets aside: partners and Google providers refused, its Google signals off, the refusal letters back; the services confirmed one by one stay
	voidIabOptin: function()
	{
		var that = this;

		try {
			if( that.iab_voiding ) return;

			var keys = map_iab_optin_keys();
			var raw = MAP_Cookie.read( MAP_CONSENT_STATUS );

			// its Google signals off in the stored state and, if already out, in the page
			if( keys.length && typeof raw === 'string' && raw !== '' )
			{
				var stored = {};

				raw.split( '|' ).forEach( function( pair ) { var bits = pair.split( ':' ); if( bits.length === 2 ) stored[ bits[0] ] = ( bits[1] === 'true' ) ? 'granted' : 'denied'; } );
				keys.forEach( function( k ) { if( k in stored ) stored[ k ] = 'denied'; } );

				that.saveGoogleConsentStatusToCookie( stored );
			}

			var change = {};

			keys.forEach( function( k ) { if( ( MAP_SYS.current_gconsent || {} )[ k ] === 'granted' ) change[ k ] = 'denied'; } );

			if( Object.keys( change ).length ) that.updateGoogleConsentbyKeyValues( change, true, true );

			that.writeRefusalMark( 'r', true );
			that.writeRefusalMark( 'p', true );
			that.iab_voiding = true;

			var iabOn = !!( typeof map_full_config !== 'undefined' && map_full_config && map_full_config.load_iab_tcf );
			var gesture = that.iab_gesture;

			// queued before the module starts, so the stored string is not told before the refusal
			if( iabOn && !MAP_SYS.iab_early_init_done && !MAP_SYS.iab_pending_consent ) MAP_SYS.iab_pending_consent = 'deny';

			// the partners and the Google providers refused once the module is there; the mark goes only once that is saved
			( async() => {
				try {
					while( !MAP_SYS.map_document_load ) {
						await new Promise( resolve => setTimeout( resolve, 10 ) );
					}

					// the module can be injected after this point
					for( var i = 0; iabOn && typeof window.MAPIABTCF_denyAllConsent !== 'function' && i < 50; i++ ) {
						await new Promise( resolve => setTimeout( resolve, 100 ) );
					}

					var module = ( typeof window.MAPIABTCF_denyAllConsent === 'function' );
					// a later gesture on the advertising partners already took the place of this choice
					var superseded = ( that.iab_gesture !== gesture );

					if( module && !superseded ) window.MAPIABTCF_denyAllConsent( true );

					var denied = !superseded && ( module ? await that.iabDenyOutcome() : !iabOn );

					// replaced by a later acceptance the mark goes now, by a later refusal once the module has nothing waiting
					if( superseded && that.iab_gesture_accept ) that.dropCookie( map_iab_optin_name() );
					else if( superseded ) that.dropIabOptinSettled();
					else if( denied ) that.dropCookie( map_iab_optin_name() );
					else that.iab_void_failed = true;
				}
				catch( error )
				{
					that.iab_void_failed = true;
					console.error( error );
				}

				that.updateSomeConsentGivenStatus();
				that.markSignalConsent();
				that.iab_voiding = false;

				if( typeof window.MAPRefreshGPP === 'function' ) window.MAPRefreshGPP();
			})();
		}
		catch( error )
		{
			that.iab_voiding = false;
			console.error( error );
		}
	},

	//resolves true once a refusal of all the advertising partners is saved by the module, false while it still waits for the vendor list
	iabDenyOutcome: function()
	{
		var settle = function( left, polls ) {
			var queued = ( typeof MAP_SYS !== 'undefined' && MAP_SYS && MAP_SYS.iab_pending_consent === 'deny' );
			var load = queued ? MAP_SYS.iab_full_init_promise : null;

			if( queued && left > 0 && load && typeof load.then === 'function' )
			{
				return Promise.resolve( load ).catch( function() {} ).then( function() { return settle( left - 1, polls ); } );
			}

			// the full load can start a moment after the refusal is queued
			if( queued && polls > 0 ) return new Promise( function( resolve ) { setTimeout( resolve, 100 ); } ).then( function() { return settle( left, polls - 1 ); } );

			// applied by the module, or replaced by a later choice on the partners
			return !queued;
		};

		try {
			return Promise.resolve( settle( 3, 50 ) );
		}
		catch( error )
		{
			console.error( error );
			return Promise.resolve( false );
		}
	},

	//drops the mark of an «accept all» of the advertising partners once nothing waits in the module, or once its refusal is saved
	dropIabOptinSettled: function()
	{
		var that = this;

		try {
			if( !MAP_Cookie.exists( map_iab_optin_name() ) ) return;

			var gesture = that.iab_gesture;

			( async() => {
				try {
					while( !MAP_SYS.map_document_load ) {
						await new Promise( resolve => setTimeout( resolve, 10 ) );
					}

					// the refusal of the same gesture reaches the module right after the page load
					await new Promise( resolve => setTimeout( resolve, 20 ) );

					var pending = MAP_SYS.iab_pending_consent;
					var settled = !pending || ( pending === 'deny' && await that.iabDenyOutcome() );

					if( settled && that.iab_gesture === gesture && MAP_Cookie.exists( map_iab_optin_name() ) ) that.dropCookie( map_iab_optin_name() );
				}
				catch( error )
				{
					console.error( error );
				}
			})();
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//counts the gestures on the advertising partners of the panel, and whether the last one accepts; the number of this one
	iabGestureNext: function( accept )
	{
		this.iab_gesture = ( typeof this.iab_gesture === 'number' ? this.iab_gesture : 0 ) + 1;
		this.iab_gesture_accept = ( accept === true );
		this.iab_void_failed = false;

		return this.iab_gesture;
	},

	//resolves with iabAcceptSaved() once an «accept all» left waiting by the advertising module has had its load attempts
	iabAcceptOutcome: function()
	{
		var that = this;

		var settle = function( left ) {
			var load = ( typeof MAP_SYS !== 'undefined' && MAP_SYS ) ? MAP_SYS.iab_full_init_promise : null;

			if( left > 0 && load && MAP_SYS.iab_pending_consent === 'accept' && typeof load.then === 'function' )
			{
				return Promise.resolve( load ).catch( function() {} ).then( function() { return settle( left - 1 ); } );
			}

			return Promise.resolve( that.iabAcceptSaved() );
		};

		try {
			return settle( 3 );
		}
		catch( error )
		{
			console.error( error );
			return Promise.resolve( false );
		}
	},

	//the advertising signals of the Google Consent Mode, or the listed ones, turned on or off through their switches, as the switches do; the signals changed, null for none
	iabGoogleAds: function( on, only )
	{
		var that = this;

		try {
			if( !that.settingsModal ) return null;

			var keys = Array.isArray( only ) ? only : [ 'ad_storage', 'ad_user_data', 'ad_personalization' ];
			var value = on ? 'granted' : 'denied';
			var current = MAP_SYS.current_gconsent || {};
			var change = {};

			that.settingsModal.querySelectorAll( '.map-consent-mode-preference-checkbox.map-consent-google' ).forEach( function( elem ) {
				var key = elem.getAttribute( 'data-consent-key' );

				if( keys.indexOf( key ) === -1 ) return;

				elem.value = on ? '1' : '0';
				MAP.mapSyncSlider( elem );

				if( current[ key ] !== value ) change[ key ] = value;
			});

			if( !Object.keys( change ).length ) return null;

			that.updateGoogleConsentbyKeyValues( change, true );

			return change;
		}
		catch( error )
		{
			console.error( error );
			return null;
		}
	},

	//true when «accept all» of the advertising partners turns the Google advertising signals on for this visitor
	iabGoogleAdsWithAll: function()
	{
		if( map_gpc_active() || ( map_optout_holds() && !this.isSplitPreview() ) ) return false;

		return !this.iabSignalScope() || ( this.iabAllFull() && !map_optout_consent_flows_off() );
	},

	//the two notes on the Google advertising signals, kept once found: the bundle rewrites the pane they sit in; null for a note the panel does not have
	iabConsentModeNotes: function()
	{
		var modal = this.settingsModal;

		if( !this.ccpa_iab_cmode_notes && modal ) this.ccpa_iab_cmode_notes = [ modal.querySelector( '#map-iab-cmode-note' ), modal.querySelector( '#map-iab-cmode-gpc-note' ) ];

		return this.ccpa_iab_cmode_notes || [ null, null ];
	},

	//the notes above «accept all» and «reject all» of the advertising partners on the Google advertising signals, linked to both buttons
	syncIabConsentModeNotes: function()
	{
		var that = this;

		try {
			var modal = that.settingsModal;

			if( !modal ) return;

			var pane = modal.querySelector( '#map-privacy-iab-tcf-wrapper' );
			var buttons = pane ? Array.prototype.slice.call( pane.querySelectorAll( '.map-privacy-iab-tcf-accept-all-button, .map-privacy-iab-tcf-deny-all-button' ) ) : [];
			var keys = [ 'ad_storage', 'ad_user_data', 'ad_personalization' ];
			var switches = Array.prototype.filter.call( modal.querySelectorAll( '.map-consent-mode-preference-checkbox.map-consent-google' ), function( elem ) { return keys.indexOf( elem.getAttribute( 'data-consent-key' ) ) !== -1; } );
			// the signal note says these settings stay off: only while one of them is
			var off = switches.some( function( elem ) { return elem.value !== '1'; } );
			var notes = that.iabConsentModeNotes();
			var shown = [ that.iabGoogleAdsWithAll(), map_gpc_active() && off ];
			var anchor = buttons.length ? buttons[0] : null;
			var ids = [];

			// the bundle rewrites the pane: the notes go back above the first of the two buttons, in their order, moved only when out of place
			for( var n = notes.length - 1; n >= 0; n-- )
			{
				if( !notes[ n ] || !anchor || !anchor.parentNode ) continue;
				if( notes[ n ].nextSibling !== anchor ) anchor.parentNode.insertBefore( notes[ n ], anchor );

				anchor = notes[ n ];
			}

			notes.forEach( function( note, n ) {
				if( !note ) return;

				note.hidden = !( buttons.length && switches.length && shown[ n ] );

				if( !note.hidden ) ids.push( note.id );
			});

			buttons.forEach( function( button ) {
				var have = ( button.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( function( x ) { return x && x !== 'map-iab-cmode-note' && x !== 'map-iab-cmode-gpc-note'; } );

				have = have.concat( ids );

				if( have.length ) button.setAttribute( 'aria-describedby', have.join( ' ' ) );
				else button.removeAttribute( 'aria-describedby' );
			});
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//confirmation asked for an advertising switch: one partner, or a purpose with its partners; '' when it cannot be asked
	iabConfirmVariant: function( input )
	{
		switch( input ? input.getAttribute( 'data-iab-category' ) : null )
		{
			case 'vendorConsents':
				return 'iab-vendor';
			case 'purposes':
			case 'specialFeatures':
				return 'iab-purpose';
		}

		return '';
	},

	//true for the Google providers outside the framework, and their group switch
	isIabGoogleSwitch: function( input )
	{
		var category = input ? input.getAttribute( 'data-iab-category' ) : '';

		return category === 'googleVendors' || category === 'googleVendorsAcceptAll';
	},

	//the note above the Google providers outside the framework; null with a panel printed without it
	iabGoogleNote: function()
	{
		if( !this.ccpa_iab_google_note && this.settingsModal ) this.ccpa_iab_google_note = this.settingsModal.querySelector( '#map-ccpa-iab-google-note' );

		return this.ccpa_iab_google_note || null;
	},

	//true for the precise geolocation switch of the advertising partners
	isIabSf1Switch: function( input )
	{
		return !!input && input.getAttribute( 'data-iab-category' ) === 'specialFeatures' && input.getAttribute( 'data-iab-key' ) === '1';
	},

	//true when no «accept all» turns precise geolocation on for this visitor
	iabSf1Separated: function()
	{
		return map_iab_sf1_mode() !== '' && map_sf1_scope_visitor();
	},

	//true when precise geolocation cannot be turned on by this visitor
	iabSf1Locked: function()
	{
		return map_iab_sf1_mode() === 'off' && map_sf1_scope_visitor();
	},

	//true when this switch would turn precise geolocation on where it cannot be; toggled: it already moved, and goes back off
	iabSf1Blocked: function( input, toggled )
	{
		try {
			if( !this.isIabSf1Switch( input ) || !this.iabSf1Locked() ) return false;
			if( toggled ? input.value !== '1' : input.value === '1' ) return false;

			if( toggled )
			{
				input.value = '0';
				MAP.mapSyncSlider( input );
			}

			return true;
		}
		catch( error )
		{
			console.error( error );
			return true;
		}
	},

	//true when the advertising module leaves the listed features out of «accept all» by itself
	iabSkipsReady: function()
	{
		return typeof window.MAPIABTCF_acceptAllSkips === 'function';
	},

	//the features the module leaves out of the next «accept all»; true when precise geolocation is one of them
	iabSetAcceptAllSkips: function()
	{
		var separated = this.iabSf1Separated();

		MAP_SYS.iab_accept_all_skip_sf = separated ? [ 1 ] : [];

		return separated;
	},

	//true when the switches are turned on one by one: precise geolocation kept out with a module that cannot leave it out
	iabAcceptOneByOne: function()
	{
		return this.iabSf1Separated() && !this.iabSkipsReady();
	},

	//true when «accept all» turns this switch on: not precise geolocation kept out, not the Google providers when the switches go one by one
	iabAcceptAllTouches: function( input )
	{
		if( this.isIabSf1Switch( input ) && this.iabSf1Separated() ) return false;

		return !( this.isIabGoogleSwitch( input ) && this.iabAcceptOneByOne() );
	},

	//«accept all» of the advertising partners, saved once; full: after the vendor list is loaded; gesture: dropped if another one came meanwhile; kind: the kind of the write after the list, when the caller gives it; resolves when it was sent
	iabAcceptAll: function( full, gesture, kind )
	{
		var that = this;

		try {
			that.iabSetAcceptAllSkips();

			var oneByOne = that.iabAcceptOneByOne();
			var load = ( ( full === true || oneByOne ) && typeof window.MAPIABTCF_ensureFullInit === 'function' ) ? Promise.resolve( window.MAPIABTCF_ensureFullInit() ) : null;

			// nothing is accepted before the vendor list, and precise geolocation never
			if( oneByOne && !load ) return Promise.resolve( false );

			var accept = function() {
				// a refusal or another switch while the list was on its way decides instead
				if( typeof gesture === 'number' && that.iab_gesture !== gesture ) return false;

				if( oneByOne )
				{
					// the switches as the module wrote them once the list is loaded
					var inputs = that.settingsModal ? Array.prototype.slice.call( that.settingsModal.querySelectorAll( '.map-user-iab-preference-checkbox' ) ) : [];
					var sent = that.iabAcceptPartners( inputs );

					if( sent )
					{
						// the module wrote the pane before this choice: its switches follow the model
						inputs.forEach( function( input ) {
							var category = input.getAttribute( 'data-iab-category' );

							if( ( category === 'purposes' || category === 'specialFeatures' || category === 'vendorConsents' ) && that.iabAcceptAllTouches( input ) )
							{
								input.classList.remove( 'map-flags' );
								input.value = '1';
								MAP.mapSyncSlider( input );
							}
						});

						that.updateSomeConsentGivenStatus();
					}

					return sent;
				}

				if( typeof window.MAPIABTCF_acceptAllConsent !== 'function' ) return false;

				window.MAPIABTCF_doSetUserInteraction();
				window.MAPIABTCF_acceptAllConsent( true );

				// after the vendor list the module keeps the pane it wrote before: purposes and partners follow the model
				if( full === true && that.settingsModal )
				{
					that.settingsModal.querySelectorAll( '.map-user-iab-preference-checkbox' ).forEach( function( input ) {
						var category = input.getAttribute( 'data-iab-category' );

						if( ( category === 'purposes' || category === 'specialFeatures' || category === 'vendorConsents' ) && that.iabAcceptAllTouches( input ) )
						{
							input.classList.remove( 'map-flags' );
							input.value = '1';
							MAP.mapSyncSlider( input );
						}
					});
				}

				that.updateSomeConsentGivenStatus();

				return true;
			};

			if( !load ) return Promise.resolve( accept() );

			var done = load.then( kind ? function() { return map_cookie_gesture( kind, accept ); } : accept ).catch( function( error ) {
				console.error( error );
				return false;
			});

			// the interface is told closed after this choice, not before it with the state it replaces
			that.iab_accept_pending = done;
			done.then( function() { if( that.iab_accept_pending === done ) that.iab_accept_pending = null; } );

			return done;
		}
		catch( error )
		{
			console.error( error );
			return Promise.resolve( false );
		}
	},

	//resolves once an «accept all» of the advertising partners still on its way is saved
	iabAcceptSettled: function()
	{
		var that = this;
		var pending = this.iab_accept_pending;

		// waits again, after the reactions to this choice, when a later attempt of the module took its place meanwhile
		return pending ? pending.then( function() { return new Promise( function( resolve ) { setTimeout( resolve, 0 ); } ); } ).then( function() { return that.iabAcceptSettled(); } ) : Promise.resolve();
	},

	//the precise geolocation note under its switch and the note next to «accept all», shown to the visitors they speak to
	syncIabSf1Notes: function()
	{
		var that = this;

		try {
			var modal = that.settingsModal;

			if( !modal ) return;

			if( !that.iab_sf1_note ) that.iab_sf1_note = modal.querySelector( '#map-iab-sf1-note' );
			if( !that.iab_sf1_all_note ) that.iab_sf1_all_note = modal.querySelector( '#map-iab-sf1-all-note' );

			var pane = modal.querySelector( '#map-privacy-iab-tcf-wrapper' );
			var separated = that.iabSf1Separated();
			var note = that.iab_sf1_note;
			var allNote = that.iab_sf1_all_note;

			// the bundle rewrites the pane: the notes go back under the switch and after the buttons
			if( note )
			{
				var row = pane ? pane.querySelector( '.map_iab_description_wrapper[data-iab-category="specialFeatures"][data-iab-key="1"]' ) : null;
				var header = row ? row.querySelector( '.map-tab-header' ) : null;

				if( header && header.nextSibling !== note ) header.parentNode.insertBefore( note, header.nextSibling );

				note.hidden = !( separated && header );
			}

			if( allNote )
			{
				var deny = pane ? pane.querySelector( '.map-privacy-iab-tcf-deny-all-button' ) : null;
				var accept = pane ? pane.querySelector( '.map-privacy-iab-tcf-accept-all-button' ) : null;
				var after = deny || accept;

				if( after && after.nextSibling !== allNote ) after.parentNode.insertBefore( allNote, after.nextSibling );

				allNote.hidden = !( separated && after );

				if( accept )
				{
					var ids = ( accept.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( function( x ) { return x && x !== 'map-iab-sf1-all-note'; } );

					if( !allNote.hidden ) ids.push( 'map-iab-sf1-all-note' );

					if( ids.length ) accept.setAttribute( 'aria-describedby', ids.join( ' ' ) );
					else accept.removeAttribute( 'aria-describedby' );
				}
			}
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//the note on sensitive data in the preferences panel, for the visitors it speaks to
	syncUsSensitiveNote: function()
	{
		try {
			var el = document.getElementById( 'map-us-sensitive-note' );

			if( el ) el.hidden = !map_sf1_scope_visitor();
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//with the signal honoured and no mark, turning on an advertising switch, or all of them (input null), asks a confirmation first; true when the action stops here
	iabSignalGuard: function( input, opener, toggled )
	{
		try {
			if( input && this.iabSf1Blocked( input, toggled ) ) return true;

			this.forgetOptOutCookies();
			map_forget_choice_cookies();

			if( !this.iabSignalScope() ) return false;

			if( input )
			{
				if( this.ccpa_signal_granting === input ) return false;

				if( toggled ? input.value !== '1' : input.value === '1' ) return false;

				if( toggled )
				{
					input.value = '0';
					MAP.mapSyncSlider( input );
				}
			}
			else if( this.ccpa_signal_granting === 'iab-all' || this.ccpa_signal_granting === 'iab-all-full' )
			{
				return false;
			}

			var variant = input ? this.iabConfirmVariant( input ) : ( this.iabAllFull() ? 'iab-all-full' : 'iab-all' );

			// without the consent requests, or with a panel that cannot ask, nothing turns on
			if( map_optout_consent_flows_off() || !variant || !this.hasOptOutConfirmVariant( variant ) || !this.iabGoogleNote() ) return true;

			var slider = input ? input.nextElementSibling : null;

			this.openOptOutConfirm( variant, {
				opener: opener,
				all: !input,
				inputId: input ? input.id : '',
				service: ( slider && slider.getAttribute ) ? ( slider.getAttribute( 'aria-label' ) || '' ) : ''
			});

			return true;
		}
		catch( error )
		{
			console.error( error );
			return true;
		}
	},

	//«accept all» confirmed under the signal: the framework purposes and partners one by one, saved once at the end; true when sent
	iabAcceptPartners: function( inputs )
	{
		var list = [];
		var started = false;
		var saved = false;

		try {
			if( typeof window.MAPIABTCF_updateConsent !== 'function' || typeof window.MAPIABTCF_getVendorsList !== 'function' ) return false;

			// nothing is touched before the vendor list is loaded
			if( !window.MAPIABTCF_getVendorsList().some( function( v ) { return v && v.iabId; } ) ) return false;

			// precise geolocation kept out for this visitor stays as it is
			var separated = this.iabSf1Separated();

			( inputs || [] ).forEach( function( input ) {
				var category = input.getAttribute( 'data-iab-category' );
				var key = parseInt( input.getAttribute( 'data-iab-key' ), 10 );

				if( separated && category === 'specialFeatures' && key === 1 ) return;

				if( ( category === 'purposes' || category === 'specialFeatures' || category === 'vendorConsents' ) && !isNaN( key ) ) list.push( [ category, key ] );
			});

			if( !list.length ) return false;

			if( typeof window.MAPIABTCF_doSetUserInteraction === 'function' ) window.MAPIABTCF_doSetUserInteraction();

			started = true;

			list.forEach( function( item, n ) {
				window.MAPIABTCF_updateConsent( item[0], item[1], true, n === list.length - 1, false );
			});

			saved = true;

			return true;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
		finally
		{
			// a run stopped halfway still saves what it changed, so the stored string and the model agree
			if( started && !saved )
			{
				try {
					window.MAPIABTCF_updateConsent( list[0][0], list[0][1], true, true, false );
				}
				catch( error )
				{
					console.error( error );
				}
			}
		}
	},

	//carries on the advertising action confirmed under the signal: the switch found again by id, or «accept all»
	grantIabAfterConfirm: function( state )
	{
		var that = this;
		var opts = state.opts || {};

		if( opts.all === true )
		{
			var button = that.iabConfirmOpener( opts );

			if( !button ) return;

			that.ccpa_signal_granting = ( state.variant === 'iab-all-full' ) ? 'iab-all-full' : 'iab-all';

			try {
				button.click();
			}
			finally
			{
				that.ccpa_signal_granting = null;
			}

			return;
		}

		var input = opts.inputId ? document.getElementById( opts.inputId ) : null;

		if( !input || !input.classList.contains( 'map-user-iab-preference-checkbox' ) || input.value === '1' || !that.iabConfirmVariant( input ) ) return;

		if( that.iabSf1Blocked( input, false ) ) return;

		that.ccpa_signal_granting = input;

		try {
			input.value = '1';
			MAP.mapSyncSlider( input );
			input.dispatchEvent( new CustomEvent( 'map:toggle', { bubbles: true } ) );
		}
		finally
		{
			that.ccpa_signal_granting = null;
		}
	},

	//the advertising switch or «accept all» behind a confirmation, found again after the bundle rewrote the pane
	iabConfirmOpener: function( opts )
	{
		opts = opts || {};

		if( opts.all !== true )
		{
			var input = opts.inputId ? document.getElementById( opts.inputId ) : null;
			var slider = input ? input.nextElementSibling : null;

			return ( slider && slider.classList.contains( 'map-slider' ) ) ? slider : null;
		}

		var all = '.map-privacy-iab-tcf-accept-all-button';

		if( opts.opener && opts.opener.isConnected && typeof opts.opener.matches === 'function' && opts.opener.matches( all ) ) return opts.opener;

		return this.settingsModal ? this.settingsModal.querySelector( all ) : null;
	},

	//the focus goes back to the advertising switch or «accept all», scrolled into view; otherwise to the advertising tab, or the panel
	focusIabOpener: function( opts )
	{
		try {
			var shown = function( x ) { return !!x && typeof x.focus === 'function' && x.getClientRects().length > 0; };
			var el = this.iabConfirmOpener( opts );

			if( !shown( el ) ) el = this.settingsModal ? this.settingsModal.querySelector( '#map-privacy-iab-tcf-wrapper-tab' ) : null;
			if( !shown( el ) ) el = this.settingsModal;
			if( !shown( el ) ) return;

			el.scrollIntoView( { block: 'nearest' } );
			el.focus();
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//a switch that reached its handler under the opt-out: advertising partners go back off, turned on asks first, turned off loses its exception
	optoutToggled: function( input )
	{
		try {
			if( this.iabSf1Blocked( input, true ) ) return true;

			if( !input || this.isSplitPreview() ) return false;

			this.forgetOptOutCookies();

			if( !map_optout_holds() ) return this.signalToggleGuard( input, input.nextElementSibling, true );

			if( input.classList.contains( 'map-user-iab-preference-checkbox' ) )
			{
				input.value = '0';
				MAP.mapSyncSlider( input );
				return true;
			}

			var target = this.optoutTarget( input );

			if( !target && input.value === '1' && map_optout_consent_flows_off() )
			{
				input.value = '0';
				MAP.mapSyncSlider( input );

				return this.openOptOutUnavailable( { opener: input.nextElementSibling } );
			}

			if( !target ) return false;

			if( input.value === '1' )
			{
				if( map_optout_excepted( target.token ) ) return true;

				input.value = '0';
				MAP.mapSyncSlider( input );

				target.opener = input.nextElementSibling;

				if( map_optout_consent_flows_off() ) return this.openOptOutUnavailable( target );

				this.openOptOutConfirm( 'service', target );

				return true;
			}

			this.optoutSwitchOff( input );

			return true;
		}
		catch( error )
		{
			console.error( error );
			return true;
		}
	},

	//confirmation for a blocked content of a service under the opt-out; false when there is no switch to ask about
	openOptOutConfirmForContent: function( api_key, opener )
	{
		try {
			if( !this.settingsModal || typeof api_key !== 'string' || !/^[A-Za-z0-9_-]+$/.test( api_key ) ) return false;

			var input = this.settingsModal.querySelector( '.map_cookie_description_wrapper[data-cookie-api-key="' + api_key + '"] .map-user-preference-checkbox' );
			var target = this.optoutTarget( input );

			if( !target ) return false;

			if( map_optout_excepted( target.token ) ) return false;

			target.opener = opener;
			target.fromContent = true;

			if( map_optout_consent_flows_off() ) return this.hasOptOutConfirmVariant( 'unavailable' ) && this.openOptOutConfirm( 'unavailable', target );

			return this.openOptOutConfirm( 'service', target );
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//true when one more exception fits, or the token is already listed
	optoutExceptionRoom: function( target )
	{
		var list = map_optout_read().ex;

		return !!target && ( list.indexOf( target.token ) !== -1 || list.length < 50 );
	},

	//under the opt-out, the signals of one service without switches follow the exceptions only: granted when kept, denied otherwise
	applyOptOutSignals: function( apiKey )
	{
		var that = this;

		try {
			if( typeof apiKey !== 'string' || !apiKey ) return;

			var kept = map_optout_excepted_keys();

			Object.keys( that.consentModeServices ).forEach( function( vendor ) {
				var rule = that.consentModeServices[ vendor ];
				var signals = rule.services[ apiKey ];

				if( !signals || !MAP_SYS?.[ rule.flag ] || map_optout_cmode_switches( vendor ) !== false ) return;

				var current = { google: MAP_SYS.current_gconsent, clarity: MAP_SYS.current_cconsent, microsoft: MAP_SYS.current_mconsent }[ vendor ] || {};
				var changed = {};

				signals.forEach( function( k ) {
					var value = kept[k] ? 'granted' : 'denied';

					if( current[k] !== value ) changed[k] = value;
				});

				if( !Object.keys( changed ).length ) return;

				if( vendor === 'google' )
				{
					that.updateGoogleConsentbyKeyValues( changed, true );
					return;
				}

				Object.keys( changed ).forEach( function( k ) {
					if( vendor === 'clarity' ) that.updateClarityConsent( k, changed[k], true );
					else that.updateMicrosoftConsent( k, changed[k], true );
				});
			});
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//allows one service or key under the opt-out, after the confirmation
	grantOptOutException: function( target )
	{
		return map_cookie_gesture( 'point', () => {
		var that = this;

		try {
			if( !target || !map_optout_holds() ) return;

			var list = map_optout_read().ex;

			if( !that.optoutExceptionRoom( target ) ) return;

			that.dropInertRefusal();

			that.updateLastConsentRecords();

			if( target.kind === 'service' )
			{
				MAP_Cookie.set( target.cookieName, '1', MAP_SYS.map_cookie_expire );

				that.setOptOutExceptions( list.concat( [ target.token ] ) );

				that.settingsModal.querySelectorAll( '.map-user-preference-checkbox[data-cookie-baseindex="' + target.token.slice( 1 ) + '"]' ).forEach( function( elm ) {
					elm.value = '1';
					MAP.mapSyncSlider( elm );
				});

				if( typeof window.CookieShield?.resetAcceptedAllCache === 'function' ) window.CookieShield.resetAcceptedAllCache();

				that.updateSomeConsentGivenStatus();

				var wrapper = target.input ? target.input.closest( '.map_cookie_description_wrapper[data-cookie-api-key]' ) : null;

				that.applyOptOutSignals( wrapper ? wrapper.getAttribute( 'data-cookie-api-key' ) : null );

				that.tryToUnblockScripts( true, target.cookieName );

				return;
			}

			that.setConsentKey( target.input, 'granted' );
			that.setOptOutExceptions( list.concat( [ target.token ] ) );

			if( typeof window.CookieShield?.resetAcceptedAllCache === 'function' ) window.CookieShield.resetAcceptedAllCache();

			that.updateSomeConsentGivenStatus();
		}
		catch( error )
		{
			console.error( error );
		}
		} );
	},

	//turns a Consent Mode switch and its twins to a value, writing the stored state
	setConsentKey: function( elem, value )
	{
		var that = this;
		var consent_key = elem.getAttribute( 'data-consent-key' );

		if( elem.classList.contains( 'map-consent-clarity' ) ) that.updateClarityConsent( consent_key, value, true );
		if( elem.classList.contains( 'map-consent-microsoft' ) ) that.updateMicrosoftConsent( consent_key, value, true );
		if( elem.classList.contains( 'map-consent-google' ) ) that.updateGoogleConsentbyKeyValue( consent_key, value, true );

		that.settingsModal.querySelectorAll( '.map-consent-mode-preference-checkbox[data-consent-key="' + consent_key + '"]' ).forEach( function( elm ) {
			elm.value = ( value === 'granted' ) ? '1' : '0';
			MAP.mapSyncSlider( elm );
		});
	},

	//a switch turned off under the opt-out: the refusal stays whole, the exception goes
	optoutSwitchOff: function( input )
	{
		return map_cookie_gesture( 'point', () => {
		var that = this;

		try {
			var target = that.optoutTarget( input );

			if( !target ) return;

			that.updateLastConsentRecords();

			if( target.kind === 'service' )
			{
				MAP_Cookie.set( target.cookieName, '-1', MAP_SYS.map_cookie_expire );

				that.settingsModal.querySelectorAll( '.map-user-preference-checkbox[data-cookie-baseindex="' + target.token.slice( 1 ) + '"]' ).forEach( function( elm ) {
					elm.value = '0';
					MAP.mapSyncSlider( elm );
				});
			}
			else
			{
				that.setConsentKey( target.input, 'denied' );
			}

			that.setOptOutExceptions( map_optout_read().ex.filter( function( t ) { return t !== target.token; } ) );

			if( typeof window.CookieShield?.resetAcceptedAllCache === 'function' ) window.CookieShield.resetAcceptedAllCache();

			that.updateSomeConsentGivenStatus();

			if( target.kind === 'service' )
			{
				var wrapper = input.closest( '.map_cookie_description_wrapper[data-cookie-api-key]' );

				that.applyOptOutSignals( wrapper ? wrapper.getAttribute( 'data-cookie-api-key' ) : null );
				that.tryToUnblockScripts( true, target.cookieName );
			}
		}
		catch( error )
		{
			console.error( error );
		}
		} );
	},

	//«Reject» of the banner or of the advertising partners under the opt-out: every refusal back, no exception left
	optoutRefuseAll: function( fromBanner )
	{
		var that = this;

		try {
			// the refusal, the exceptions dropped and the mark are one write
			return map_cookie_gesture( 'whole', () => {
			that.updateLastConsentRecords();
			that.refuseImplicitConsent();
			that.setOptOutExceptions( [] );
			that.touchOptOutMark();

			if( fromBanner === true )
			{
				that.dispatchConsentEvents( 'myagileprivacy_cookie_reject' );
				that.reject_close();
				return;
			}

			that.dispatchConsentEvents( 'myagileprivacy_iab_reject_all' );

			if( that.bar_open ) that.hideBar();

			that.updateSomeConsentGivenStatus();
			that.tryToUnblockScripts( true, null );
			}, { unlisted: false } );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//withdrawal of the opt-out, after its confirmation: the cookie choices stay as they are
	withdrawOptOut: function( acceptAll )
	{
		var that = this;
		var origin = ( acceptAll === true ) ? 'banner' : 'tab';

		try {
			if( that.ccpa_withdrawing || that.isSplitPreview() ) return;

			that.ccpa_withdrawing = true;

			var box = that.getOptOutConfirm();

			if( box ) box.querySelectorAll( 'button' ).forEach( function( b ) { b.disabled = true; } );

			// listening before asking: the answer may come back synchronously
			var account = ( window.MAP_ADV_ACCOUNT_SYNC === true ) ? that.waitAccountWithdrawal( 1500 ) : Promise.resolve( true );

			that.emitOptOutEvent( 'myagileprivacy_withdraw_confirmed', { origin: origin } );

			account.then( function( ok ) {
				if( ok === false )
				{
					that.ccpa_withdrawing = false;

					if( box )
					{
						box.querySelectorAll( 'button' ).forEach( function( b ) { b.disabled = false; } );

						var error = box.querySelector( '.map-ccpa-confirm-error' );

						if( error ) error.textContent = box.getAttribute( 'data-map-ccpa-error' ) || '';

						// the disabled button lost the focus
						var question = box.querySelector( '.map-ccpa-confirm-question' );

						if( question ) question.focus();
					}

					return;
				}

				that.finishOptOutWithdrawal( origin, acceptAll === true );
			});
		}
		catch( error )
		{
			that.ccpa_withdrawing = false;
			console.error( error );
		}
	},

	//waits for the answer of the account: false only on an explicit failure, true when it is late
	waitAccountWithdrawal: function( ms )
	{
		return new Promise( function( resolve ) {
			var done = false;

			var listener = function( e ) {
				if( done ) return;

				done = true;
				window.removeEventListener( 'myagileprivacy_withdraw_account', listener );
				resolve( !( e && e.detail && e.detail.ok === false ) );
			};

			window.addEventListener( 'myagileprivacy_withdraw_account', listener );

			setTimeout( function() {
				if( done ) return;

				done = true;
				window.removeEventListener( 'myagileprivacy_withdraw_account', listener );
				resolve( true );
			}, ms );
		});
	},

	//writes the withdrawal, then reloads
	finishOptOutWithdrawal: function( origin, acceptAll )
	{
		var that = this;

		try {
			// the withdrawal is one write; the «accept all» below is its own gesture
			map_cookie_gesture( 'plain', () => {
			that.writeOptOutCookie( 'wd', String( that.nowSeconds() ), true );
			that.writeOptOutCookie( 'optout', null );
			that.writeOptOutCookie( 'ex', null );
			that.writeRefusalMark( null );
			} );

			if( typeof window.MAPUpdateGPP === 'function' ) window.MAPUpdateGPP( false );
			if( typeof window.CookieShield?.resetAcceptedAllCache === 'function' ) window.CookieShield.resetAcceptedAllCache();

			that.emitOptOutEvent( 'myagileprivacy_optout_withdrawn', { origin: origin } );

			// the confirmed «accept all» is the same answer as the banner's Accept, advertising partners included, written before the reload
			var iab = ( acceptAll === true ) ? Promise.resolve( that.acceptEverything( true ) ) : Promise.resolve();

			that.settleWithin( Promise.all( [ iab, that.renewOptOut( false ) ] ), ( acceptAll === true ) ? 4000 : 1500 ).then( function() {
				try {
					// after a plain withdrawal the banner asks which services to turn on
					if( acceptAll !== true ) window.sessionStorage.setItem( 'map_ccpa_after', 'withdrawn' );
				}
				catch( e )
				{
					MapLogger.debug( e );
				}

				that.reloadPage();
			});
		}
		catch( error )
		{
			that.ccpa_withdrawing = false;
			console.error( error );
		}
	},

	//the advertising partner switches stay locked under the opt-out, with the note that says why; one slider, or all of them
	syncIabOptOutLock: function( oneSlider )
	{
		var that = this;

		try {
			var modal = that.settingsModal;

			if( !modal ) return;

			// the bundle syncs its switches one by one: the state and the note are worked out once for the whole run
			var batch = oneSlider ? that.ccpa_iab_batch : null;

			if( batch && ( !batch.note || batch.note.isConnected !== false ) )
			{
				that.syncIabOptOutSlider( oneSlider, batch.mode, batch.note, batch.holds, batch.sf1 );
				return;
			}

			that.ccpa_iab_batch = null;

			that.syncIabSf1Notes();
			that.syncIabConsentModeNotes();

			// precise geolocation: described by its note, locked where it cannot be turned on
			var sf1 = { note: !!( that.iab_sf1_note && !that.iab_sf1_note.hidden ), locked: that.iabSf1Locked() };

			var holds = map_optout_holds();
			var signal = !holds && !that.isSplitPreview() && map_optout_strict();
			var googleNote = that.iabGoogleNote();
			// 'all': nothing turns on; 'google': under the signal only the Google providers outside the framework stay off
			var mode = ( that.isSplitPreview() || !( holds || signal ) ) ? '' :
				( ( holds || map_optout_consent_flows_off() || !that.hasOptOutConfirmVariant( 'iab-vendor' ) || !googleNote ) ? 'all' : 'google' );

			var spare = that.iabGoogleFullNote();

			// the note about the signal only with the signal honoured; otherwise the Google providers stay off only one by one, and their note says that
			if( mode === 'google' && spare && !map_gpc_active() )
			{
				var lockNote = googleNote;

				googleNote = spare;
				spare = lockNote;
			}

			if( spare ) spare.hidden = true;

			var pane = modal.querySelector( '#map-privacy-iab-tcf-wrapper' );

			if( !that.ccpa_iab_note ) that.ccpa_iab_note = modal.querySelector( '#map-ccpa-iab-note' );

			var allNote = that.ccpa_iab_note;
			var allText = ( allNote && mode === 'all' ) ? that.fillIabOptOutNote( allNote ) : false;
			var group = ( pane && mode === 'google' ) ? pane.querySelector( '.map_iab_description_wrapper[data-iab-category="googleVendorsAcceptAll"]' ) : null;
			// the note says these providers remain off: only while at least one of them is
			var googleOff = !!group && Array.prototype.some.call( pane.querySelectorAll( '.map-user-iab-preference-checkbox[data-iab-category="googleVendors"], .map-user-iab-preference-checkbox[data-iab-category="googleVendorsAcceptAll"]' ), function( input ) { return input.value !== '1'; } );

			// the bundle rewrites the pane: the note goes back at its top, or above the Google providers when only they stay off
			if( allNote && pane && allText && allNote.parentNode !== pane ) pane.insertBefore( allNote, pane.firstChild );
			if( group && group.parentNode && googleNote.nextSibling !== group ) group.parentNode.insertBefore( googleNote, group );

			if( allNote ) allNote.hidden = !( pane && allText );
			if( googleNote ) googleNote.hidden = !googleOff;

			var note = ( allNote && !allNote.hidden ) ? allNote : ( ( googleNote && !googleNote.hidden ) ? googleNote : null );

			if( oneSlider )
			{
				that.ccpa_iab_batch = { mode: mode, holds: holds, note: note, sf1: sf1 };
				Promise.resolve().then( function() { that.ccpa_iab_batch = null; } );

				that.syncIabOptOutSlider( oneSlider, mode, note, holds, sf1 );
				return;
			}

			modal.querySelectorAll( '.map-user-iab-preference-checkbox' ).forEach( function( input ) {
				var slider = input.nextElementSibling;

				if( slider && slider.classList.contains( 'map-slider' ) ) that.syncIabOptOutSlider( slider, mode, note, holds, sf1 );
			});

			modal.querySelectorAll( '.map-privacy-iab-tcf-accept-all-button' ).forEach( function( button ) {
				if( mode === 'all' ) button.setAttribute( 'aria-disabled', 'true' );
				else button.removeAttribute( 'aria-disabled' );
			});
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//the note names the tab where the opt-out is withdrawn, and keeps only the sentence before that name when the tab is not available
	fillIabOptOutNote: function( note )
	{
		var that = this;

		if( typeof that.ccpa_iab_note_tpl !== 'string' ) that.ccpa_iab_note_tpl = note.textContent || '';

		var tpl = that.ccpa_iab_note_tpl;
		var at = tpl.indexOf( '{tab}' );

		if( at === -1 ) return true;

		var link = that.settingsModal ? that.settingsModal.querySelector( '#map-privacy-ccpa-wrapper-tab' ) : null;
		// without a mark, or without the withdrawal button, the tab is no way out of the opt-out
		var sale = ( typeof map_full_config !== 'undefined' && !!map_full_config && map_full_config.ccpa_optout_tab === true );
		var label = ( sale && link && !that.isSettingsTabDormant( link ) && map_optout_holds() && !map_optout_consent_flows_off() ) ? ( link.textContent || '' ).trim() : '';

		if( label !== '' )
		{
			note.textContent = tpl.split( '{tab}' ).join( label );
			return true;
		}

		var cut = tpl.lastIndexOf( '. ', at );

		if( cut > 0 )
		{
			note.textContent = tpl.slice( 0, cut + 1 );
			return true;
		}

		return false;
	},

	//aria-disabled and the note description on one advertising partner switch; without the mark a switch already on can still be turned off
	syncIabOptOutSlider: function( slider, mode, note, holds, sf1 )
	{
		var ids = ( slider.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( function( x ) { return x && x !== 'map-ccpa-iab-note' && x !== 'map-ccpa-iab-google-note' && x !== 'map-ccpa-iab-google-full-note' && x !== 'map-iab-sf1-note'; } );
		var input = slider.previousElementSibling;
		var locked = mode === 'all' || ( mode === 'google' && this.isIabGoogleSwitch( input ) );
		var off = locked && ( holds === true || !input || input.value !== '1' );

		if( off && note && note.id ) ids.push( note.id );

		// precise geolocation: its own note, and where it cannot be turned on only turning it off stays possible
		if( sf1 && this.isIabSf1Switch( input ) )
		{
			if( sf1.note ) ids.push( 'map-iab-sf1-note' );
			if( sf1.locked && input.value !== '1' ) off = true;
		}

		if( ids.length ) slider.setAttribute( 'aria-describedby', ids.join( ' ' ) );
		else slider.removeAttribute( 'aria-describedby' );

		if( off ) slider.setAttribute( 'aria-disabled', 'true' );
		else slider.removeAttribute( 'aria-disabled' );
	},

	//requests from the tab, bound once
	bindOptOutRequests: function()
	{
		var that = this;

		if( that.ccpa_requests_bound ) return;

		that.ccpa_requests_bound = true;

		window.addEventListener( 'myagileprivacy_optout_request', function( e ) {
			var source = ( e && e.detail && e.detail.source === 'policy' ) ? 'policy' : 'tab';

			if( map_optout_holds() ) return;

			that.applyOptOutRequest( source );
		});

		// opens the confirmation only: no script can withdraw an opt-out by itself
		window.addEventListener( 'myagileprivacy_withdraw_request', function( e ) {
			if( !map_optout_holds() || that.isSplitPreview() ) return;

			var opener = ( e && e.detail && e.detail.opener && e.detail.opener.nodeType === 1 && that.settingsModal && that.settingsModal.contains( e.detail.opener ) ) ? e.detail.opener : null;

			// the tab hides its withdrawal button in this case: a request from an earlier tab script changes nothing
			if( map_optout_consent_flows_off() ) return;

			that.openOptOutConfirm( 'withdraw', { opener: opener || document.activeElement } );
		});
	},

	//stored state of a Consent Mode read back for a restore: after a refusal of everything nothing granted, and the cookie follows
	maskedStoredConsent: function( vendor, cookieValue )
	{
		var parsed = ( vendor === 'clarity' ) ? this.parseClarityConsentStatus( cookieValue ) :
			( ( vendor === 'microsoft' ) ? this.parseMicrosoftConsentStatus( cookieValue ) : this.parseGoogleConsentStatus( cookieValue ) );
		var masked = map_refusal_safe( parsed );

		try {
			if( masked && JSON.stringify( masked ) !== JSON.stringify( parsed ) )
			{
				if( vendor === 'clarity' ) this.saveClarityConsentStatusToCookie( masked );
				else if( vendor === 'microsoft' ) this.saveMicrosoftConsentStatusToCookie( masked );
				else this.saveGoogleConsentStatusToCookie( masked );
			}
		}
		catch( error )
		{
			console.error( error );
		}

		return masked;
	},

	//brings every active Consent Mode to the signals of a refusal, sending only what changes and without recording a choice; true leaves the keys allowed under the opt-out
	applyRefusalSignals: function( keepExceptions )
	{
		var that = this;

		try {
			var kept = ( keepExceptions === true ) ? map_optout_excepted_keys() : {};

			Object.keys( that.consentModeServices ).forEach( function( vendor ) {
				var rule = that.consentModeServices[ vendor ];

				if( !MAP_SYS?.[ rule.flag ] ) return;

				var current = { google: MAP_SYS.current_gconsent, clarity: MAP_SYS.current_cconsent, microsoft: MAP_SYS.current_mconsent }[ vendor ] || {};

				// the stored state decides the four Google keys
				if( vendor === 'google' && keepExceptions === true && map_cookie_on() )
				{
					var saved = map_cookie_rule( 'signals' ), denied = {};

					if( !saved ) return;

					saved.sets[0][1].split( '|' ).forEach( function( p ) { denied[ p.split( ':' )[0] ] = 'denied'; } );
					map_cookie_write( saved, null );
					that.updateGoogleConsentbyObj( { ...current, ...denied }, false, true );
					return;
				}
				var keys = rule.keys.filter( function( k ) { return current[k] !== 'denied' && !kept[k]; } );

				if( !keys.length ) return;

				if( vendor === 'google' )
				{
					var changed = {};
					keys.forEach( function( k ) { changed[k] = 'denied'; } );
					that.updateGoogleConsentbyObj( { ...current, ...changed }, true, true );
					return;
				}

				keys.forEach( function( k ) {
					if( vendor === 'clarity' ) that.updateClarityConsent( k, 'denied', true, true );
					else that.updateMicrosoftConsent( k, 'denied', true, true );
				});
			});

			return true;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	//init data for Clarity consent mode
	setupClarityConsentMode: function()
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function setupClarityConsentMode' );

			if( typeof map_full_config === 'undefined' )
			{
				return false;
			}

			MAP_SYS.clarity_cmode = map_full_config?.enable_clarity_cmode;

			if( MAP_SYS.clarity_cmode )
			{
				if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting default value for consent mode (Clarity)' );

				//save starting consent
				MAP_SYS.starting_cconsent = map_full_config?.cmode_clarity_default_consent_obj;

				var cookieValue = MAP_Cookie.read( MAP_CLARITY_CONSENT_STATUS );

				// the stored state is restored only alongside a choice that still holds
				if( cookieValue && map_stored_choice_holds() )
				{
					var this_cconsent = that.maskedStoredConsent( 'clarity', cookieValue );

					//setting initial current_gconsent value (deep copy using spread operator)
					MAP_SYS.current_cconsent = { ...this_cconsent };

					try {

						// Map keys: remove "clarity_" prefix and replace "_storage" with "_Storage"
						var current_cconsent_fixed = Object.fromEntries(
						  Object.entries(this_cconsent).map(([key, value]) => {
						    // Remove "clarity_" prefix if present
						    var newKey = key.startsWith('clarity_') ? key.slice('clarity_'.length) : key;
						    // Replace all occurrences of "_storage" with "_Storage"
						    newKey = newKey.replace(/_storage/g, '_Storage');
						    return [newKey, value];
						  })
						);

						if( typeof window.clarity !== 'undefined' )
						{
							window.clarity( 'consentv2', {
							  source: MAP_SYS.clarity_cmp_id,
							  ...current_cconsent_fixed
							});
						}
					}
					catch( error )
					{
						console.error( error );
					}
				}
				else
				{
					//no cookie value case

					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting default consent (Clarity)' );

					//setting initial current_gconsent value (deep copy using spread operator)
					MAP_SYS.current_cconsent = { ...MAP_SYS.starting_cconsent };

					try {

						// Map keys: remove "clarity_" prefix and replace "_storage" with "_Storage"
						var current_cconsent_fixed = Object.fromEntries(
						  Object.entries( MAP_SYS.starting_cconsent ).map(([key, value]) => {
						    // Remove "clarity_" prefix if present
						    var newKey = key.startsWith('clarity_') ? key.slice('clarity_'.length) : key;
						    // Replace all occurrences of "_storage" with "_Storage"
						    newKey = newKey.replace(/_storage/g, '_Storage');
						    return [newKey, value];
						  })
						);

						if( typeof window.clarity !== 'undefined' )
						{
							window.clarity( 'consentv2', {
							  source: MAP_SYS.clarity_cmp_id,
							  ...current_cconsent_fixed
							});
						}
					}
					catch( error )
					{
						console.error( error );
					}

					that.saveClarityConsentStatusToCookie( MAP_SYS.current_cconsent );
				}
			}

			return true;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//init data for Microsoft consent mode
	setupMicrosoftConsentMode: function()
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function setupMicrosoftConsentMode' );

			if( typeof map_full_config === 'undefined' )
			{
				return false;
			}

			MAP_SYS.microsoft_cmode = map_full_config?.enable_microsoft_cmode;

			if( MAP_SYS.microsoft_cmode )
			{
				if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting default value for consent mode (Microsoft)' );

				//save starting consent
				MAP_SYS.starting_mconsent = map_full_config?.cmode_microsoft_default_consent_obj;

				var cookieValue = MAP_Cookie.read( MAP_MICROSOFT_CONSENT_STATUS );

				// the stored state is restored only alongside a choice that still holds
				if( cookieValue && map_stored_choice_holds() )
				{
					var this_mconsent = that.maskedStoredConsent( 'microsoft', cookieValue );

					//setting initial current_gconsent value (deep copy using spread operator)
					MAP_SYS.current_mconsent = { ...this_mconsent };

					try {

						var current_mconsent_fixed = Object.fromEntries(
						  Object.entries( this_mconsent ).map( ([key, value] ) => [
							key.startsWith( 'microsoft_' ) ? key.slice( 'microsoft_'.length) : key,
							value
						  ])
						);

						if( typeof window.uetq !== 'undefined' )
						{
							window.uetq.push( 'consent', 'default', { ...current_mconsent_fixed } );
						}
					}
					catch( error )
					{
						console.error( error );
					}
				}
				else
				{
					//no cookie value case

					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting default consent (Microsoft)' );

					//setting initial current_gconsent value (deep copy using spread operator)
					MAP_SYS.current_mconsent = { ...MAP_SYS.starting_mconsent };

					try {

						var current_mconsent_fixed = Object.fromEntries(
						  Object.entries( MAP_SYS.starting_mconsent ).map( ([key, value] ) => [
							key.startsWith( 'microsoft_' ) ? key.slice( 'microsoft_'.length) : key,
							value
						  ])
						);

						if( typeof window.uetq !== 'undefined' )
						{
							window.uetq.push( 'consent', 'default', { ...current_mconsent_fixed } );
						}

					}
					catch( error )
					{
						console.error( error );
					}

					that.saveMicrosoftConsentStatusToCookie( MAP_SYS.current_mconsent );
				}
			}

			return true;
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//earlier suffix of this site's consent cookies, '' when there is none or it is the current one
	legacyResetPostfix : function()
	{
		var legacy = map_legacy_reset_postfix( this.settings );
		var current = ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '';

		return ( legacy && legacy !== current ) ? legacy : '';
	},

	//true when the only choice is a refusal saved under the earlier cookie name
	legacyRefusal : function()
	{
		try {
			var settings = this.settings || ( ( typeof map_cookiebar_settings !== 'undefined' ) ? map_cookiebar_settings : null );
			var legacy = map_legacy_reset_postfix( settings );
			var current = ( typeof MAP_POSTFIX === 'string' ) ? MAP_POSTFIX : '';

			return !!legacy && legacy !== current &&
				!MAP_Cookie.exists( MAP_ACCEPTED_ALL_COOKIE_NAME ) &&
				!MAP_Cookie.exists( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) &&
				MAP_Cookie.read( 'map_accepted_all_cookie_policy' + legacy ) === '-1';
		}
		catch( e )
		{
			return false;
		}
	},

	//removes the consent cookies of this site named with an earlier suffix
	dropLegacyResetCookies : function()
	{
		try {
			if( typeof MAP_Cookie.getCookieNameList !== 'function' || typeof MAP_Cookie.delete !== 'function' ) return;

			var legacy = this.legacyResetPostfix();

			if( !legacy ) return;

			var list = MAP_Cookie.getCookieNameList();

			for( var i = 0; i < list.length; i++ )
			{
				var name = list[i];
				var base = ( name.length > legacy.length && name.slice( -legacy.length ) === legacy ) ? name.slice( 0, -legacy.length ) : '';

				if( /^map_(accepted_all_cookie_policy|accepted_something_cookie_policy|consent_status|microsoft_consent_status|clarity_consent_status|user_uuid|last_c_m_date|implicit_consent|gpc_consent|iab_optin|refusal_mark|cookie_\d+)$/.test( base ) )
				{
					MAP_Cookie.delete( name );
				}
			}
		}
		catch( e )
		{
			MapLogger.debug( e );
		}
	},

	//memorize last consent modification date, uuid generation eventually
	updateLastConsentRecords : function()
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'updateLastConsentRecords' );

			that.dropLegacyResetCookies();

			// a recorded choice replaces an implicit consent
			if( MAP_Cookie.exists( map_implicit_consent_name() ) ) that.dropCookie( map_implicit_consent_name() );
			if( MAP_Cookie.exists( map_signal_consent_name() ) ) that.dropCookie( map_signal_consent_name() );

			let date = new Date();
			let dateString = date.toISOString();

			MAP_SYS.last_consent_modify_date = date;

			MAP_Cookie.set( MAP_LAST_CONSENT_MODIFY_DATE, dateString, MAP_SYS.map_cookie_expire );

			// the mark of an «accept all» of the advertising partners lasts as long as the choices next to it, read fresh as another tab may have dropped it
			var optin = map_choice_cookie( map_iab_optin_name() );

			if( typeof optin === 'string' && optin !== '' ) MAP_Cookie.set( map_iab_optin_name(), optin, MAP_SYS.map_cookie_expire );

			if( !MAP_Cookie.exists( MAP_USER_UUID ) )
			{
				let uuid = that.generateUUID();

				if( uuid )
				{
					MAP_SYS.user_uuid = uuid;

					MAP_Cookie.set( MAP_USER_UUID, uuid, MAP_SYS.map_cookie_expire );

					that.userUuidWritten();
				}
			}

			// a choice made over a kept refusal answers its request too
			that.touchKeptRefusal();

			return true;
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//used on init
	retrieveLastConsentDate : function()
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_Cookie.exists( MAP_LAST_CONSENT_MODIFY_DATE ) )
			{
				let dateStringFromCookie = MAP_Cookie.read( MAP_LAST_CONSENT_MODIFY_DATE );
				let dateFromCookie = new Date (dateStringFromCookie );

				MAP_SYS.last_consent_modify_date = dateFromCookie;

				return dateFromCookie;
			}

			return null;
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//used on init
	retrieveLastConsentUUID : function()
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_Cookie.exists( MAP_USER_UUID ) )
			{
				let value = MAP_Cookie.read( MAP_USER_UUID );

				MAP_SYS.user_uuid = value;

				return value;
			}

			return null;
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//uuid generation
	generateUUID : function()
	{
		try {

			if( window.crypto && window.crypto.getRandomValues )
			{
				return ([1e7]+-1e3+-4e3+-8e3+-1e11).replace(/[018]/g, c =>
			(c ^ window.crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> c / 4).toString(16)
		);
			}

			return ([1e7]+-1e3+-4e3+-8e3+-1e11).replace(/[018]/g, function( c ) {
				return ( c ^ Math.random() * 16 >> c / 4 ).toString( 16 );
			});
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//true when the page is rendered as a banner preview
	isSplitPreview: function()
	{
		return (
			typeof map_full_config !== 'undefined' &&
			map_full_config &&
			map_full_config.split_test &&
			map_full_config.split_test.preview === true
		);
	},

	//true when the page is the response to a form submission
	isPostMode: function()
	{
		return ( !!this?.settings && this.settings.post_mode == 1 );
	},

	toggleBar: function()
	{
		//for preserving scope
		var that = this;

		try
		{

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function toggleBar' );

			// the show/hide decision waits for the geo zone; mapGeoApply() calls toggleBar() again
			var geoDefer = ( MAP_SYS.geo_enabled && ! MAP_SYS.geo_resolved ) && ! that.isSplitPreview();
			if( geoDefer )
			{
				MAP_SYS.geo_bar_deferred = true;
				MapLogger.log( 'MAP-GEO', 'toggleBar: deferred show/hide until geo resolved (listeners still bound)' );
			}

			// no-block zone hides the banner; GPC keeps it visible only while no choice is stored.
			var geoNoBlock = ( MAP_SYS.geo_enabled && MAP_SYS.geo_resolved && MAP_SYS.geo_eff_type === 'noblock' );

			if( geoNoBlock && map_gpc_active() )
			{
				geoNoBlock = false;
				MapLogger.log( 'MAP-GEO', 'toggleBar: GPC active in no-block zone → banner kept unless a choice is stored' );
			}

			if( geoNoBlock && map_us_implicit_blocked() )
			{
				geoNoBlock = false;
				MapLogger.log( 'MAP-GEO', 'toggleBar: US zone without implicit consent on this host → banner kept unless a choice is stored' );
			}

			// the opt-out outlives the choice cookies: their refusal is written again, so the banner asks only when the request is due
			if( !geoDefer && !that.isSplitPreview() && ( map_optout_holds() || map_refusal_reapply() ) &&
				!MAP_Cookie.exists( MAP_ACCEPTED_ALL_COOKIE_NAME ) && !MAP_Cookie.exists( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) )
			{
				map_cookie_gesture( 'whole', () => {
				MAP_Cookie.set( MAP_ACCEPTED_ALL_COOKIE_NAME, '-1', MAP_SYS.map_cookie_expire );
				MAP_Cookie.set( MAP_ACCEPTED_SOMETHING_COOKIE_NAME, '-1', MAP_SYS.map_cookie_expire );
				that.writeRefusalMark( 'r', true );
				}, { unlisted: false } );
			}

			// a write of the consent cookie still pending counts as no choice: the banner asks, in every zone
			var pendingWrite = map_cookie_pending();

			// the opt-out asks again after 24 months, in every zone and over the stored refusal
			var optoutDue = !geoDefer && !that.isSplitPreview() && map_optout_banner_due();

			if( optoutDue ) that.labelBarForOptOut();

			// a kept refusal is asked again after 12 months, in every zone and over the stored refusal
			var refusalDue = !geoDefer && !that.isSplitPreview() && !optoutDue && map_refusal_banner_due();

			if( refusalDue )
			{
				that.refusal_bar_due = true;
				that.labelBarForRefusal();
			}

			if( ! geoDefer )
			{
			if( that.isSplitPreview() || optoutDue || refusalDue || pendingWrite ||
				( ! geoNoBlock &&
				!MAP_Cookie.exists( MAP_ACCEPTED_ALL_COOKIE_NAME ) &&
				!MAP_Cookie.exists( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) )
				)
			{
				if( MAP_SYS.in_iab_context )
				{
					(async() => {

						while( !MAP_SYS.map_document_load )
						{
							//MapLogger.log( 'not defined yet' );
							await new Promise( resolve => setTimeout( resolve, 10 ) );
						}

						(async() => {
							//MapLogger.log("waiting for variable");
							while( typeof window.MAPIABTCF_brief_html_initted == 'function' &&
								!window.MAPIABTCF_brief_html_initted() )
							{
								//MapLogger.log( 'not defined yet' );
								await new Promise( resolve => setTimeout( resolve, 10 ) );
							}
							//MapLogger.log("variable is defined");
							that.displayBar();

							// asked again over a stored choice: the advertising module learns the interface is on screen, as with the widget
							if( ( optoutDue || refusalDue ) && window.MAPIABTCF_ui_guard === true && typeof window.MAPIABTCF_showCMPUI === 'function' ) { window.MAPIABTCF_showCMPUI(); }

							setTimeout( function() {
								var scroll_to_top = document.querySelector( '.map_notification-message.map-iab-context' );
								if( scroll_to_top && window.getComputedStyle( that.bar_elm ).position === 'fixed' ) {
									scroll_to_top.scrollIntoView( { behavior: 'smooth' } );
								}
							}, 400);

						})();

					})();
				}
				else
				{
					that.displayBar();
				}
			}
			else
			{
				that.hideBar();
			}
			} // end if( ! geoDefer )

			this.showagain_elm.querySelectorAll( '.showConsent' ).forEach( function( $this ) {
				// Bind once per node (toggleBar may run multiple times: defer + finalize).
				if( $this.getAttribute( 'data-map-sc-bound' ) === '1' ) { return; }
				$this.setAttribute( 'data-map-sc-bound', '1' );
				$this.addEventListener( 'click', function( e ) {
					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered showConsent' );

					e.preventDefault();
					e.stopImmediatePropagation();

					if( that.openPanelForSignal( $this ) ) return;

					if( that.isBarHiddenByOthers() )
					{
						that.markBarHiddenByOthers();
						that.openHiddenBannerHelp( $this );
						return;
					}

					that.bar_blocked = false;

					if( window.MAPIABTCF_ui_guard === true && typeof window.MAPIABTCF_showCMPUI === 'function' ) { window.MAPIABTCF_showCMPUI(); }

					that.dispatchConsentEvents( 'myagileprivacy_resurface' );

					//animation
					var that_animation = MAP.bar_elm.getAttribute( 'data-animation' );
					var that_id_selector = '#' + MAP.bar_elm.getAttribute( 'id' );

					var animation_params = {
						targets: that_id_selector,
						easing: 'easeInOutQuad',
						duration: 1000
					};

					setTimeout( function() {
						MAP.showagain_elm.style.display = 'none';
						MAP.bar_elm.focus();
					}, 150 );

					map_animate({
						targets: MAP.showagain_elm,
						easing: 'easeInOutQuad',
						duration: 150,
						opacity: 0,
						complete: function( anim ) {
							MAP.showagain_elm.style.display = 'none';
							MAP.bar_elm.focus();
						}
					} );

					setTimeout( function() {

						try
						{

							switch( that_animation )
							{
								case 'slide':

									var y_value = '0vh';
									var x_value = '0vw';

									if( MAP.bar_elm.classList.contains( 'map_floating_banner' ) )
									{
										y_value = '3vh';
										x_value = '3vw';
									}

									var $this = MAP.bar_elm;

									if( MAP.bar_elm.className.includes( 'mapPositionBottom' ) ) {
										$this.style.bottom = '-100vh';
										animation_params['bottom'] = y_value;
									}
									else if( MAP.bar_elm.className.includes( 'mapPositionTop' ) ) {
										$this.style.top = '-100vh';
										animation_params['top'] = y_value;
									}
									else if( MAP.bar_elm.className.includes( 'mapPositionCenterLeft' ) ) {
										$this.style.left = '-100vw';
										animation_params['left'] = x_value;
									}
									else if( MAP.bar_elm.className.includes( 'mapPositionCenterCenter' ) ) {
										$this.style.top = '-100%';
										animation_params['top'] = '50%';
									}
									else if( MAP.bar_elm.className.includes( 'mapPositionCenterRight' ) ) {
										$this.style.right = '-100vw';
										animation_params['right'] = x_value;
									}

									MAP.bar_elm.style.display = 'block';
									map_animate(animation_params );
									break;

								case 'fade':
									document.querySelector( that_id_selector ).style.opacity = '0';
									MAP.bar_elm.style.display = 'block';

									animation_params['opacity'] = '1';
									animation_params['duration'] = '500';

									map_animate(animation_params );

									break;

								case 'zoom':
									document.querySelector( that_id_selector ).style.transform = 'scale(0)';
									MAP.bar_elm.style.display = 'block';

									animation_params['scale'] = '1';
									map_animate(animation_params );

									break;

								default: // no animation -> value = "none"
									MAP.bar_elm.style.display = 'block';
									break;
							}

							that.bar_open = true;
							that.dispatchConsentEvents( 'myagileprivacy_bar_shown' );
							that.bar_elm.focus();
							that.optimizeMobile();

						}
						catch( error )
						{
							console.error( error );
						}

					},100 );
				});
			});

			//bof user consent review trigger

			// bound once: toggleBar may run twice (defer + finalize)
			if( that.bar_resurface_ready !== true )
			{
			that.bar_resurface_ready = true;

			that.bar_elm.addEventListener( 'triggerShowAgainDisplay', function( e ) {
				if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered triggerShowAgainDisplay' );

				e.preventDefault();
				e.stopImmediatePropagation();

				if( that.isBarHiddenByOthers() )
				{
					that.markBarHiddenByOthers();
					that.openHiddenBannerHelp();
					return;
				}

				that.bar_blocked = false;

				if( window.MAPIABTCF_ui_guard === true && typeof window.MAPIABTCF_showCMPUI === 'function' ) { window.MAPIABTCF_showCMPUI(); }

				//animation
				var that_animation = MAP.bar_elm.getAttribute('data-animation');
				var that_id_selector = '#' + MAP.bar_elm.getAttribute('id');

				var animation_params = {
					targets: that_id_selector,
					easing: 'easeInOutQuad',
					duration: 1000
				};

				setTimeout( function() {
					MAP.showagain_elm.style.display = 'none';
				}, 150 );

				map_animate({
					targets: MAP.showagain_elm,
					easing: 'easeInOutQuad',
					duration: 150,
					opacity: 0,
					complete: function(anim) {
						MAP.showagain_elm.style.display = 'none';
					}
				} );

				setTimeout( function() {

					try {

						switch( that_animation )
						{
							case 'slide':

								var y_value = '0vh';
								var x_value = '0vw';

								if( MAP.bar_elm.classList.contains( 'map_floating_banner' ) )
								{
									y_value = '3vh';
									x_value = '3vw';
								}

								var element = document.querySelector( that_id_selector );

								if( MAP.bar_elm.className.includes( 'mapPositionBottom' ) ) {
									element.style.bottom = '-100vh';
									animation_params['bottom'] = y_value;
								}
								else if( MAP.bar_elm.className.includes( 'mapPositionTop' ) ) {
									element.style.top = '-100vh';
									animation_params['top'] = y_value;
								}
								else if( MAP.bar_elm.className.includes( 'mapPositionCenterLeft' ) ) {
									element.style.left = '-100vw';
									animation_params['left'] = x_value;
								}
								else if( MAP.bar_elm.className.includes( 'mapPositionCenterCenter' ) ) {
									element.style.top = '-100%';
									animation_params['top'] = '50%';
								}
								else if( MAP.bar_elm.className.includes( 'mapPositionCenterRight') ) {
									element.style.right = '-100vw';
									animation_params['right'] = x_value;
								}

								MAP.bar_elm.style.display = 'block';
								map_animate(animation_params );
								break;

							case 'fade':
								document.querySelector( that_id_selector ).style.opacity = '0';
								MAP.bar_elm.style.display = 'block';

								animation_params['opacity'] = '1';
								animation_params['duration'] = '500';

								map_animate(animation_params );

								break;

							case 'zoom':
								document.querySelector( that_id_selector ).style.transform = 'scale(0)';
								MAP.bar_elm.style.display = 'block';

								animation_params['scale'] = '1';
								map_animate(animation_params );
								break;

							default: // no animation -> value = "none"
								MAP.bar_elm.style.display = 'block';
								break;
						}

						that.bar_open = true;
						that.dispatchConsentEvents( 'myagileprivacy_bar_shown' );
						that.bar_elm.focus();
						that.optimizeMobile();
					}
					catch( error )
					{
						console.error( error );
					}

				}, 100 );
			});
			}

			document.body.addEventListener( 'click', function( e ) {

				var targetElement = e.target;
				var matchFound = false;
				var levelsToCheck = 2;

				while( levelsToCheck > 0 && targetElement )
				{
					if( targetElement.matches( '.showConsentAgain' ) )
					{
						matchFound = true;
						break;
					}
					targetElement = targetElement.parentElement;
					levelsToCheck--;
				}

				if( matchFound )
				{
					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered showConsentAgain' );
					e.preventDefault();
					e.stopImmediatePropagation();

					that.forgetOptOutCookies();

					// under the opt-out a blocked content asks for its own service
					if( map_optout_holds() && !that.isSplitPreview() && targetElement.matches( '.map_inline_notify[data-cookie-api-key]' ) &&
						that.openOptOutConfirmForContent( targetElement.getAttribute( 'data-cookie-api-key' ), targetElement ) ) return;

					if( that.openPanelForSignal( targetElement ) ) return;

					if( that.isBarHiddenByOthers() )
					{
						that.markBarHiddenByOthers();
						that.openHiddenBannerHelp( targetElement );
						return;
					}

					that.dispatchConsentEvents( 'myagileprivacy_resurface' );

					var event = new CustomEvent( 'triggerShowAgainDisplay' );
					that.bar_elm.dispatchEvent( event );
				}
			});

			//eof user consent review trigger

		}
		catch( error )
		{
			console.error( error );
		}
	},

	createInlineNotify: function()
	{
		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function createInlineNotify' );

			//for preserving scope
			var that = this;

			if( typeof CookieShield !== 'undefined' &&
				CookieShield )
			{
				var detectedKeys = CookieShield.getDetectedKeys();

				Object.keys( detectedKeys ).forEach( function( key ) {

					var api_key = detectedKeys[key];

					var $custom_ref = document.querySelector( '.map_custom_notify.map_api_key_' + api_key );

					if( $custom_ref )
					{
						$custom_ref.style.display = 'block';
						$custom_ref.classList.add( 'mapShowItem' );
					}
				});
			}

			var $map_blocked_content = document.querySelectorAll( '.map_blocked_content' );

			$map_blocked_content.forEach( function( $this) {

				var api_key = $this.getAttribute( 'data-cookie-api-key' );

				var $custom_ref = document.querySelectorAll( '.map_custom_notify.map_api_key_' + api_key );

				$custom_ref.forEach( function( customRef ) {
					if( customRef )
					{
						customRef.style.display = 'block';
						customRef.classList.add( 'mapShowItem' );
					}
				});

			});

			var $show_inline_notify = document.querySelectorAll( '.iframe_src_blocked.map_show_inline_notify:not(._is_activated):not(.map_inline_notify_done)' );

			$show_inline_notify.forEach( function( $this ) {

				var height = $this.offsetHeight;

				var width = $this.offsetWidth;

				var is_absolute = false;

				try {
					is_absolute = ( window.getComputedStyle( $this ).position === 'absolute' );
				}
				catch( e ) {}

				var api_key = $this.getAttribute( 'data-cookie-api-key' );

				var the_friendly_name = '';
				var friendly_name = $this.getAttribute( 'data-friendly_name' );

				if( friendly_name )
				{
					the_friendly_name = friendly_name;
				}

				$this.style.display = 'none';
				$this.classList.add( 'map_inline_notify_done' );

				var kind = $this.classList.contains( 'map_video_block' ) ? 'video'
						 : $this.classList.contains( 'map_maps_block' ) ? 'maps' : '';

				var html;

				if( kind === 'video' )
				{
					var video_text = that.settings.blocked_content_text;

					html = "<div class='map_inline_notify map_inline_notify_video map_video_placeholder showConsentAgain' data-cookie-api-key='"+api_key+"'>"
						+ "<span class='map_video_play' aria-hidden='true'></span>"
						+ "<span class='map_inline_notify_text'>"+video_text+"</span>"
						+ "<span class='map_video_controls' aria-hidden='true'><span class='map_video_controls_play'></span><span class='map_video_controls_bar'><span class='map_video_controls_dot'></span></span><span class='map_video_controls_full'></span></span>"
						+ "</div>";
				}
				else if( kind === 'maps' )
				{
					var maps_text = that.settings.blocked_content_text;

					html = "<div class='map_inline_notify map_inline_notify_maps map_maps_placeholder showConsentAgain' data-cookie-api-key='"+api_key+"'>"
						+ "<span class='map_maps_pin' aria-hidden='true'></span>"
						+ "<span class='map_inline_notify_text'>"+maps_text+"</span>"
						+ "<span class='map_maps_controls' aria-hidden='true'><span class='map_maps_controls_zoom_in'></span><span class='map_maps_controls_zoom_out'></span></span>"
						+ "</div>";
				}
				else
				{
					html = "<div class='map_inline_notify showConsentAgain' data-cookie-api-key='"+api_key+"'>"+that.settings.blocked_content_text+"<br>"+the_friendly_name+"</div>";
				}

				//temp div for inject via vanilla js
				var tempDiv = document.createElement( 'div' );
				tempDiv.innerHTML = html;

				var $injected = tempDiv.firstChild;
				$this.parentNode.insertBefore( $injected, $this.nextSibling );

				if( is_absolute )
				{
					$injected.style.position = 'absolute';
					$injected.style.top = '0';
					$injected.style.left = '0';
					$injected.style.width = '100%';
					$injected.style.height = '100%';
				}
				else
				{
					//fluid sizing: match the replaced embed, never exceed it, keep its proportions
					$injected.style.width = '100%';

					if( width > 0 )
					{
						$injected.style.maxWidth = width + 'px';
					}

					if( width > 0 && height > 0 )
					{
						$injected.style.aspectRatio = width + ' / ' + height;
					}
					else if( height > 0 )
					{
						$injected.style.height = height + 'px';
					}
				}

				if( that.settings.inline_notify_color )
				{
					$injected.style.color = that.settings.inline_notify_color;
				}

				if( that.settings.inline_notify_background )
				{
					$injected.style.backgroundColor = that.settings.inline_notify_background;
				}

			});

		}
		catch( error )
		{
			console.error( error );
		}
	},

	setupTabs: function()
	{
		//for preserving scope
		var that = this;

		try {

			var nav = that.settingsModal ? that.settingsModal.querySelector( '.map-wrappertab-navigation' ) : null;

			if( !nav ) return;

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function setupTabs' );

			that.syncSettingsTabsAria( nav );

			nav.addEventListener( 'click', function( e ) {

				var link = ( e.target && e.target.closest ) ? e.target.closest( 'a' ) : null;

				if( !link || !nav.contains( link ) ) return;

				e.preventDefault();

				that.selectSettingsTab( link );
			});

			// arrows move the focus only, Enter and Space select (usabilityEvents)
			nav.addEventListener( 'keydown', function( e ) {

				var link = ( e.target && e.target.closest ) ? e.target.closest( 'a' ) : null;

				if( !link || !nav.contains( link ) ) return;

				var tabs = that.getSettingsTabLinks();
				var i = tabs.indexOf( link );
				var next = null;

				if( i === -1 ) return;

				switch( e.key )
				{
					case 'ArrowRight':
					case 'Right':
						next = tabs[ ( i + 1 ) % tabs.length ];
						break;

					case 'ArrowLeft':
					case 'Left':
						next = tabs[ ( i - 1 + tabs.length ) % tabs.length ];
						break;

					case 'Home':
						next = tabs[0];
						break;

					case 'End':
						next = tabs[ tabs.length - 1 ];
						break;

					default:
						return;
				}

				e.preventDefault();

				if( next ) next.focus();
			});
		}
		catch( error )
		{
			console.error( error );
		}
	},

	// markup from an older cache has no tab roles
	syncSettingsTabsAria: function( nav )
	{
		//for preserving scope
		var that = this;

		if( !nav || nav.getAttribute( 'role' ) === 'tablist' ) return;

		nav.setAttribute( 'role', 'tablist' );

		nav.querySelectorAll( 'li' ).forEach( function( $li ) {
			$li.setAttribute( 'role', 'presentation' );
		});

		nav.querySelectorAll( 'li a' ).forEach( function( $link ) {

			var on = $link.classList.contains( 'active-wrappertab-nav' );
			var pane = that.getSettingsTabPane( that.getSettingsTabId( $link ) );

			$link.setAttribute( 'role', 'tab' );
			$link.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			$link.setAttribute( 'tabindex', on ? '0' : '-1' );

			if( pane && pane.id )
			{
				if( !$link.id ) $link.id = pane.id + '-tab';

				$link.setAttribute( 'aria-controls', pane.id );
				pane.setAttribute( 'role', 'tabpanel' );
				pane.setAttribute( 'aria-labelledby', $link.id );
			}
		});
	},

	getSettingsTabId: function( link )
	{
		var tabHref = ( link && link.getAttribute( 'href' ) ) || '';
		var lastIndex = tabHref.lastIndexOf( '#' );

		if( lastIndex !== -1 )
		{
			return tabHref.substring( lastIndex + 1 );
		}

		return 'map-privacy-iab-tcf-wrapper';
	},

	getSettingsTabPane: function( id )
	{
		var modal = this.settingsModal;
		var found = null;

		if( !modal || !id ) return null;

		modal.querySelectorAll( '.map-consent-extrawrapper .map-wrappertab' ).forEach( function( $pane ) {
			if( !found && ( $pane.id === id || $pane.classList.contains( id ) ) )
			{
				found = $pane;
			}
		});

		return found;
	},

	isSettingsTabDormant: function( link )
	{
		var li = link ? link.closest( 'li' ) : null;

		return !!( li && li.classList.contains( 'map-tab-dormant' ) );
	},

	// tab links that can be selected, in menu order
	getSettingsTabLinks: function()
	{
		//for preserving scope
		var that = this;

		var modal = this.settingsModal;
		var links = [];

		if( !modal ) return links;

		modal.querySelectorAll( '.map-wrappertab-navigation li a' ).forEach( function( $link ) {
			if( !that.isSettingsTabDormant( $link ) )
			{
				links.push( $link );
			}
		});

		return links;
	},

	getSettingsTabLink: function( id )
	{
		//for preserving scope
		var that = this;

		var found = null;

		this.getSettingsTabLinks().forEach( function( $link ) {
			if( !found && that.getSettingsTabId( $link ) === id )
			{
				found = $link;
			}
		});

		return found;
	},

	selectSettingsTab: function( link )
	{
		try {

			var modal = this.settingsModal;

			if( !modal || !link ) return;

			var id = this.getSettingsTabId( link );
			var pane = this.getSettingsTabPane( id );
			var was_iab = this.isIabPaneActive();

			modal.querySelectorAll( '.map-wrappertab-navigation li a' ).forEach( function( $link ) {

				var on = ( $link === link );

				$link.classList.toggle( 'active-wrappertab-nav', on );
				$link.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				$link.setAttribute( 'tabindex', on ? '0' : '-1' );
			});

			modal.querySelectorAll( '.map-consent-extrawrapper .map-wrappertab' ).forEach( function( $pane ) {
				$pane.classList.remove( 'map-wrappertab-active' );
			});

			if( pane )
			{
				pane.classList.add( 'map-wrappertab-active' );
			}

			if( id === 'map-privacy-iab-tcf-wrapper' )
			{
				this.showIabPane();
			}
			else if( was_iab )
			{
				(async() => {

					while( !MAP_SYS.map_document_load )
					{
						await new Promise( resolve => setTimeout( resolve, 10 ) );
					}

					await MAP.iabAcceptSettled();

					if( typeof window.MAPIABTCF_hideCMPUI === 'function' )
					{
						window.MAPIABTCF_hideCMPUI();
					}

				})();
			}
		}
		catch( error )
		{
			console.error( error );
		}
	},

	resetSettingsMobileView: function()
	{
		var mapSettingsMobile = document.querySelector( '.map-settings-mobile' );

		if( mapSettingsMobile && mapSettingsMobile.offsetWidth === 0 && mapSettingsMobile.offsetHeight === 0 )
		{
			var firstNavLink = this.settingsModal ? this.settingsModal.querySelector( '.map-nav-link' ) : null;

			if( firstNavLink )
			{
				firstNavLink.click();
			}
		}
	},

	// opens the second layer on a tab, without touching the banner
	showSettingsTab: function( id, opener )
	{
		try {

			if( !this.openSettingsPopup( opener ) ) return false;

			this.resetSettingsMobileView();

			var link = this.getSettingsTabLink( id );

			if( link )
			{
				link.click();
			}
			else if( id === 'map-privacy-iab-tcf-wrapper' && this.isIabPaneActive() )
			{
				this.showIabPane();
			}

			return true;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	// opens the second layer on a tab from outside the banner: closes the banner and moves the focus
	openSettingsTab: function( id, opener )
	{
		try {

			var pane = this.getSettingsTabPane( id );

			if( !pane || pane.classList.contains( 'map-tab-dormant' ) ) return false;

			if( this.bar_open )
			{
				this.hideBar();
			}

			if( !this.showSettingsTab( id, opener ) ) return false;

			var target = pane.querySelector( '.map-tab-title' ) || this.getSettingsTabLink( id );

			if( target && typeof target.focus === 'function' )
			{
				if( target !== this.getSettingsTabLink( id ) && !target.hasAttribute( 'tabindex' ) )
				{
					target.setAttribute( 'tabindex', '-1' );
				}

				target.focus();
			}

			return true;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	wakeSettingsTab: function( id )
	{
		//for preserving scope
		var that = this;

		var modal = this.settingsModal;
		var pane = this.getSettingsTabPane( id );

		if( !modal || !pane ) return false;

		pane.classList.remove( 'map-tab-dormant' );

		var nav = modal.querySelector( '.map-wrappertab-navigation' );

		if( nav )
		{
			nav.querySelectorAll( 'li a' ).forEach( function( $link ) {

				var li = $link.closest( 'li' );

				if( li && that.getSettingsTabId( $link ) === id )
				{
					li.classList.remove( 'map-tab-dormant' );
				}
			});

			if( this.getSettingsTabLinks().length >= 2 )
			{
				nav.classList.remove( 'map-tab-dormant' );
			}
		}

		this.syncIabOptOutLock();

		return true;
	},

	setupIabTCF: function()
	{
		//for preserving scope
		var that = this;

		try {

			var $map_iab_pane = that.settingsModal.querySelector( '#map-privacy-iab-tcf-wrapper' );

			if( !!$map_iab_pane )
			{
				MAP_SYS.in_iab_context = true;

				if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function setupIabTCF' );

				//first layer
				that.bar_elm.querySelectorAll( '.map-triggerGotoIABTCF' ).forEach( function( $this ) {
					$this.addEventListener( 'click', function( e ) {

						if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered map-triggerGotoIABTCF click' );

						e.preventDefault();
						e.stopImmediatePropagation();

						// full init (vendor-list.json + DOM render) in the background, ready for the IAB tab
						if( typeof window.MAPIABTCF_ensureFullInit === 'function' )
						{
							window.MAPIABTCF_ensureFullInit();
						}

						MAP.showSettingsTab( 'map-privacy-iab-tcf-wrapper', $this );

					});
				});

				that.bar_elm.querySelectorAll( '.map-triggerGotoIABTCFVendors' ).forEach( function( $this ) {
					$this.addEventListener( 'click', function( e ) {

						if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered map-triggerGotoIABTCFVendors click' );

						e.preventDefault();
						e.stopImmediatePropagation();

						MAP.showSettingsTab( 'map-privacy-iab-tcf-wrapper', $this );

						// full init (vendor DOM) before clicking the vendor list button and scrolling to it
						var _doVendorScroll = function() {
							try {

								var $vendor_list_button = document.querySelector( '#map-iab-tcf-vendor-list' );

								if( $vendor_list_button )
								{
									$vendor_list_button.click();

									setTimeout( function() {
										var $vendor_list_scrollto = document.querySelector( '#map-iab-tcf-vendor-list-scroll-here' );

										if( $vendor_list_scrollto )
										{
											$vendor_list_scrollto.scrollIntoView({ behavior: 'smooth' });
										}
									}, 200 );
								}
							}
							catch( error )
							{
								console.error( error );
							}
						};

						if( typeof window.MAPIABTCF_ensureFullInit === 'function' )
						{
							window.MAPIABTCF_ensureFullInit().then( function() {
								MAP.mapSyncAllSliders();
								setTimeout( _doVendorScroll, 200 );
							});
						}
						else
						{
							setTimeout( _doVendorScroll, 200 );
						}

					});
				});

				//bof IAB TCF init and events
				(async() => {

					while( !MAP_SYS.map_document_load )
					{
						//MapLogger.log( 'not defined yet' );
						await new Promise( resolve => setTimeout( resolve, 10 ) );
					}

					if( typeof window.initMyAgilePrivacyIabTCF === 'function' )
					{
						var this_lang_code = null;

						if( typeof map_lang_code !== 'undefined' )
						{
							this_lang_code = map_lang_code;
						}

						if( typeof map_full_config?.map_lang_code !== 'undefined' )
						{
							this_lang_code = map_full_config?.map_lang_code;
						}

						window.initMyAgilePrivacyIabTCF( this_lang_code );
					}

				})();
				//eof IAB TCF init and events
			}

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//returns vendor list
	returnVendorsList: function()
	{
		//for preserving scope
		var that = this;

		try {

			var standard_vendors = [];
			var other_iab_and_google_vendors = [];
			var vendors_all = [];

			for ( const [key, value] of Object.entries( map_full_config?.cookie_api_key_remote_id_map_active || {} ) )
			{
				let item = {
					name: key,
					iabId: null
				}

				standard_vendors.push( item );
			}

			if( typeof window.MAPIABTCF_getVendorsList === 'function' )
			{
				other_iab_and_google_vendors = window.MAPIABTCF_getVendorsList();
			}

			vendors_all = [ ...standard_vendors, ...other_iab_and_google_vendors ];

			return vendors_all;
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//updating SYS_MAP some positive consent status
	updateSomeConsentGivenStatus: function()
	{
		//for preserving scope
		var that = this;

		try {

			let acceptedAll_status = MAP_Cookie.read( MAP_ACCEPTED_ALL_COOKIE_NAME );
			const atLeastSomeCModeV2ConsentGranted = Object.values( MAP_SYS?.current_gconsent ).some( value => value === 'granted' );

			if( acceptedAll_status == '1' )
			{
				MAP_SYS.some_positive_consent_given = true;
			}
			else if( atLeastSomeCModeV2ConsentGranted )
			{
				MAP_SYS.some_positive_consent_given = true;
			}
			else
			{
				let counter = 0;

				Object.entries( map_full_config?.cookie_api_key_remote_id_map_active || {} ).forEach( ([key, value] ) => {

					if( MAP_Cookie.read( value ) == '1')
					{
						counter++;
					}
				});

				if( typeof window.MAPIABTCF_getSomePositiveConsentStatus === 'function' )
				{
					if( window.MAPIABTCF_getSomePositiveConsentStatus() )
					{
						counter++;
					}
				}

				if( counter == 0 )
				{
					MAP_SYS.some_positive_consent_given = false;
				}
				else
				{
					MAP_SYS.some_positive_consent_given = true;
				}
			}

			that.updateOptOutStatus();
		}
		catch( error )
		{
			console.error( error );
		}

	},

	attachEvents: function()
	{
		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function attachEvents' );

			//for preserving scope
			var that = this;

			//click over pseudo-label
			that.settingsModal.addEventListener( 'click', function( e ) {

				if( e.target.matches( '.map-slider' ) )
				{
					// Find the class that starts with "map-for-"
					let classList = [...e.target.classList];
					let mapForClass = classList.find( cls => cls.startsWith( 'map-for-' ) );
					if( !mapForClass ) return;

					let for_attribute = mapForClass.replace( 'map-for-', '' );
					if( !for_attribute ) return;

					const final_target = document.getElementById( for_attribute );

					if( final_target )
					{
						// under the opt-out a switch may need a confirmation, or stay as it is
						if( that.optoutToggleGuard( final_target, e.target ) ) return;

						// Toggle value for hidden input and sync slider appearance
						final_target.value = ( final_target.value === '1' ) ? '0' : '1';
						MAP.mapSyncSlider( final_target );

						//propagate event via custom event (hidden inputs don't fire native click)
						final_target.dispatchEvent( new CustomEvent( 'map:toggle', { bubbles: true } ) );
					}
				}
			});

			that.accept_button.addEventListener( 'click', function( e ) {
				if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered map-accept-button click' );

				e.preventDefault();
				e.stopImmediatePropagation();

				// another tab may have changed them since the page loaded
				that.forgetOptOutCookies();

				// under the opt-out accepting asks a separate confirmation first; a panel without it leads to the tab
				if( map_optout_holds() && !that.isSplitPreview() )
				{
					var due = map_optout_banner_due();
					var sale = ( typeof map_full_config !== 'undefined' && !!map_full_config && map_full_config.ccpa_optout_tab === true );
					var opened = ( that.ccpa_bar_labelled === true && that.openOptOutConfirm( 'all', { opener: this, closeBar: true } ) ) ||
						( sale && that.openSettingsTab( 'map-privacy-ccpa-wrapper', this ) ) || that.openPanelForSignal( this );

					// from the periodic request, closing the panel is the answer
					if( due && opened ) that.ccpa_due_answer = true;
					return;
				}

				// a refusal kept meanwhile, from another tab: nothing is granted, the preferences panel opens
				if( map_refusal_kept() && !that.isSplitPreview() )
				{
					if( that.openPanelForSignal( this ) ) that.hideBar();
					return;
				}

				// the signal honoured on the visitor's state: nothing is granted, the preferences panel opens
				if( map_signal_strict() && !that.isSplitPreview() )
				{
					if( that.openPanelForSignal( this ) ) that.hideBar();
					return;
				}

				// while the zone is still owed nothing is granted either
				if( map_signal_held() && !that.isSplitPreview() )
				{
					if( that.openSettingsPopup( this ) ) that.hideBar();
					return;
				}

				that.acceptEverything();
			});


			that.reject_button.forEach( function( button ) {
				button.addEventListener( 'click', function( e ) {

					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered map-reject-button click' );

					e.preventDefault();
					e.stopImmediatePropagation();

					var $this = this;

					that.forgetOptOutCookies();

					// under the opt-out: every refusal back, no exception left, the request answered
					if( map_optout_holds() && !that.isSplitPreview() )
					{
						// «Keep my opt-out» answers the banner and changes nothing else
						if( that.ccpa_bar_labelled === true )
						{
							that.touchOptOutMark();
							that.dispatchConsentEvents( 'myagileprivacy_cookie_reject' );
							that.hideBar();
							return;
						}

						that.optoutRefuseAll( true );
						return;
					}

					map_cookie_gesture( 'whole', () => {
					// a second click while the banner closes is the same gesture
					if( !that.isSplitPreview() && map_refusal_keep_on() )
					{
						var rejectAt = Date.now();

						if( typeof that.reject_at === 'number' && rejectAt - that.reject_at >= 0 && rejectAt - that.reject_at < 1000 ) return;

						that.reject_at = rejectAt;
					}

					that.refusal_bar_due = false;

					that.updateLastConsentRecords();

					that.dispatchConsentEvents( 'myagileprivacy_cookie_reject' );

					var googleConsent = {};

					//uncheck consent-mode checkbox
					that.settingsModal.querySelectorAll( '.map-consent-mode-preference-checkbox' ).forEach( function( elem ) {

						elem.value = '0';
						MAP.mapSyncSlider( elem );

						var consent_key = elem.getAttribute( 'data-consent-key' );

						if( elem.classList.contains( 'map-consent-clarity' ) )
						{
							that.updateClarityConsent( consent_key, 'denied', true );
						}

						if( elem.classList.contains( 'map-consent-microsoft' ) )
						{
							that.updateMicrosoftConsent( consent_key, 'denied', true );
						}

						if( elem.classList.contains( 'map-consent-google' ) )
						{
							googleConsent[consent_key] = 'denied';
						}

					});

					// without switches in the panel the refusal covers every signal of each Consent Mode
					if( !Object.keys( googleConsent ).length ) googleConsent = that.consentWithoutSwitches( 'google', 'reject' ) || {};
					that.applyConsentWithoutSwitches( 'reject', null, false, [ 'clarity', 'microsoft' ] );

					// one update for all the keys
					that.updateGoogleConsentbyKeyValues( googleConsent, true );

					//uncheck user-preference checkbox
					that.settingsModal.querySelectorAll( '.map-user-preference-checkbox' ).forEach( function( elem ) {

						var cookieName = 'map_cookie_' + elem.getAttribute( 'data-cookie-baseindex' ) + MAP_POSTFIX;

						MAP_Cookie.set( cookieName, '-1', MAP_SYS.map_cookie_expire );

						elem.value = '0';
						MAP.mapSyncSlider( elem );
					});

					// a service this page does not list (an older page, another tab) is refused as well
					that.refuseUnlistedServices();

					//uncheck iab-preference checkbox
					that.settingsModal.querySelectorAll( '.map-user-iab-preference-checkbox' ).forEach( function( elem ) {

						elem.classList.remove( 'map-flags' ); // a choice on everything is never partial
						elem.value = '0';
						MAP.mapSyncSlider( elem );
					});

					(async() => {

						while( !MAP_SYS.map_document_load )
						{
							//MapLogger.log( 'not defined yet' );
							await new Promise( resolve => setTimeout( resolve, 10 ) );
						}

						if( typeof window.MAPIABTCF_denyAllConsent === 'function' )
						{
							window.MAPIABTCF_doSetUserInteraction();
							window.MAPIABTCF_denyAllConsent( true );

							that.updateSomeConsentGivenStatus();
						}

					})();

					that.keepBannerRefusal();
					that.keepBannerReapply();

					MAP.reject_close();
					}, { unlisted: true } );
				});
			});


			that.customize_button.addEventListener( 'click', function( e ) {

				if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered map-customize-button click' );

				e.preventDefault();
				e.stopImmediatePropagation();

				MAP.showSettingsTab( MAP.getSettingsTabLink( 'map-privacy-cookie-thirdypart-wrapper' ) ? 'map-privacy-cookie-thirdypart-wrapper' : 'map-privacy-iab-tcf-wrapper', that.customize_button );

				that.dispatchConsentEvents( 'myagileprivacy_cookie_customize' );

			});

			document.querySelector( '#mapModalClose' ).addEventListener( 'click', function( e ) {

				if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered mapModalClose click' );

				e.preventDefault();
				e.stopImmediatePropagation();

				MAP.closeSettingsPopup( 'close' );
				MAP.hideBar();

			});

			that.setupAccordion();

			if( typeof map_ajax !== 'undefined' &&
				typeof map_ajax.cookie_process_delayed_mode !== 'undefined' &&
				map_ajax.cookie_process_delayed_mode == 1
				)
			{
				//wait for page load

				(async() => {

					while( !MAP_SYS.map_document_load )
					{
						//MapLogger.log( 'not defined yet' );
						await new Promise( resolve => setTimeout( resolve, 10 ) );
					}

					that.userPreferenceInit( false );

				})();

			}
			else
			{
				that.userPreferenceInit( false );
			}

			that.bindOptOutConfirm();
			that.bindOptOutRequests();
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//«Accept» of the banner: every service, signal and advertising partner; full: the partners after the vendor list is loaded
	acceptEverything: function( full )
	{
		return map_cookie_gesture( 'whole', () => {
		var that = this;

		try {
			// a choice of the visitor, not the implicit consent of the zone
			if( that.implicit_accepting !== true ) that.dropInertRefusal();
			if( that.implicit_accepting !== true ) that.dropReapply();

			that.updateLastConsentRecords();

			that.dispatchConsentEvents( 'myagileprivacy_cookie_accept' );

			var googleConsent = {};

			//check consent-mode checkbox
			that.settingsModal.querySelectorAll( '.map-consent-mode-preference-checkbox' ).forEach( function( elem ) {
				elem.value = '1';
				MAP.mapSyncSlider( elem );

				var consent_key = elem.getAttribute( 'data-consent-key' );

				if( elem.classList.contains( 'map-consent-clarity' ) )
				{
					that.updateClarityConsent( consent_key, 'granted', true );
				}

				if( elem.classList.contains( 'map-consent-microsoft' ) )
				{
					that.updateMicrosoftConsent( consent_key, 'granted', true );
				}

				if( elem.classList.contains( 'map-consent-google' ) )
				{
					googleConsent[consent_key] = 'granted';
				}

			});

			// without switches in the panel the services of each Consent Mode decide
			if( !Object.keys( googleConsent ).length ) googleConsent = that.consentWithoutSwitches( 'google', 'accept' ) || {};
			that.applyConsentWithoutSwitches( 'accept', null, false, [ 'clarity', 'microsoft' ] );

			// one update for all the keys
			that.updateGoogleConsentbyKeyValues( googleConsent, true );

			//check user-preference checkbox
			that.settingsModal.querySelectorAll( '.map-user-preference-checkbox' ).forEach( function( elem ) {

				var cookieName = 'map_cookie_' + elem.getAttribute( 'data-cookie-baseindex' ) + MAP_POSTFIX;

				if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting 1 to cookieName=' + cookieName );

				MAP_Cookie.set( cookieName, '1', MAP_SYS.map_cookie_expire );

				elem.value = '1';
				MAP.mapSyncSlider( elem );
			});

			that.iabSetAcceptAllSkips();

			//check iab-preference checkbox
			that.settingsModal.querySelectorAll( '.map-user-iab-preference-checkbox' ).forEach( function( elem ) {

				if( !that.iabAcceptAllTouches( elem ) ) return;

				elem.classList.remove( 'map-flags' ); // a choice on everything is never partial
				elem.value = '1';
				MAP.mapSyncSlider( elem );
			});

			// a total gesture on the advertising partners: a later refusal takes its place
			var gesture = that.iabGestureNext( true );

			var iab = (async() => {

				while( !MAP_SYS.map_document_load )
				{
					//MapLogger.log( 'not defined yet' );
					await new Promise( resolve => setTimeout( resolve, 10 ) );
				}

				return that.iabAcceptAll( full === true, gesture );

			})();

			MAP.accept_close();

			return iab;
		}
		catch( error )
		{
			console.error( error );
		}
		} );
	},

	usabilityEvents: function()
	{
		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function usabilityEvents' );

			//for preserving scope
			var that = this;

			//clickable elements with keydown
			const usability_fix_items = [ that.accept_button,
				that.reject_button,
				that.customize_button,
				that.show_consent_elems,
				document.querySelectorAll( '.map-triggerGotoIABTCF' )
			];

			usability_fix_items.forEach( item => {
				if( !item ) return;

				// NodeList/HTMLCollection
				if( typeof item.forEach === 'function' )
				{
					item.forEach( el => {
						el.addEventListener( 'keydown', function( e ) {
							if( e.key === 'Enter' || e.key === ' ' )
							{
								e.preventDefault();
								this.click();
							}
						});
					});
				}

				//single element
				else if( item.addEventListener )
				{
					item.addEventListener( 'keydown', function( e ) {
						if( e.key === 'Enter' || e.key === ' ' )
						{
							e.preventDefault();
							this.click();
						}
					});
				}
			});

			that.settingsModal.addEventListener( 'keydown', function( e ) {

				if( e.target.matches( '.map_expandItem' ) ||
					e.target.matches( '.map-tab-navigation' ) ||
					e.target.matches( '.map-privacy-iab-button' )
				)
				{
					if( e.key === ' ' || e.key === 'Spacebar' || e.key === 'Enter' )
					{
						e.preventDefault();
						e.target.click();
					}
				}

				//checkbox
				if( e.target.matches( '[role="checkbox"]' ) )
				{
					if( e.key === ' ' || e.key === 'Spacebar' || e.key === 'Enter' )
					{
						e.preventDefault();

						// Find the class that starts with "map-for-"
						let classList = [...e.target.classList];
						let mapForClass = classList.find( cls => cls.startsWith( 'map-for-' ) );
						if( !mapForClass ) return;

						let for_attribute = mapForClass.replace( 'map-for-', '' );
						if( !for_attribute ) return;

						const final_target = document.getElementById( for_attribute );

						if( final_target )
						{
							// under the opt-out a switch may need a confirmation, or stay as it is
							if( that.optoutToggleGuard( final_target, e.target ) ) return;

							// Toggle value for hidden input and sync slider appearance
							final_target.value = ( final_target.value === '1' ) ? '0' : '1';
							MAP.mapSyncSlider( final_target );

							//propagate event via custom event (hidden inputs don't fire native click)
							final_target.dispatchEvent( new CustomEvent( 'map:toggle', { bubbles: true } ) );
						}
					}
				}
			});

		}
		catch( error )
		{
			console.error( error );
		}
	},

	checkBlockedContent: function()
	{
		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function checkBlockedContent' );

			//for preserving scope
			var that = this;

			// no notice in reply to a privacy signal in a no-block zone, or while the zone is unknown, nor under the opt-out or a kept refusal
			var signalQuiet = map_optout_strict() || map_optout_holds() || ( MAP_SYS.geo_enabled &&
				map_gpc_active() &&
				( !MAP_SYS.geo_resolved || MAP_SYS.geo_eff_type === 'noblock' ) );

			var $map_blocked_content = document.querySelectorAll( '.map_blocked_content:not(._is_activated):not(._map_jq_wait)' );

			if( !!$map_blocked_content && $map_blocked_content?.length )
			{
				//calc data
				var blocked_friendly_name = [];

				$map_blocked_content.forEach( function( $this ) {

					var this_friendly_name = $this.getAttribute( 'data-friendly_name' );

					if( this_friendly_name )
					{
						blocked_friendly_name.push( this_friendly_name );
					}

				});

				if( typeof CookieShield !== 'undefined' &&
					CookieShield &&
					typeof CookieShield.getDetectedFriendlyNames !== 'undefined' )
				{
					var other_names = CookieShield.getDetectedFriendlyNames();

					other_names.forEach( function( v ) {

						if( v )
						{
							if( v?.desc )
							{
								blocked_friendly_name.push( v.desc );
							}
							else
							{
								blocked_friendly_name.push( v );
							}

						}
					});
				}

				var blocked_friendly_name_unique = blocked_friendly_name.filter((v, i, a) => a.indexOf(v) === i);

				that.blocked_friendly_name_string = blocked_friendly_name_unique.join( ', ' );

				//check if to show
				if( blocked_friendly_name_unique.length && !signalQuiet &&
					( !that.bar_open || that.settings.show_ntf_bar_on_not_yet_consent_choice ) )
				{
					if( that.blocked_content_notification && that.blocked_content_notification )
					{
						if( that.blocked_friendly_name_string )
						{
							that.map_blocked_elems_desc.innerHTML = that.blocked_friendly_name_string;
						}
						else
						{
							that.map_blocked_elems_desc.style.opacity = 0;
							that.map_blocked_elems_desc.style.display = 'block';

							map_animate({
								targets: that.map_blocked_elems_desc,
								easing: 'easeInOutQuad',
								duration: 150,
								opacity: 1,
								complete: function(anim) {
								}
							} );

						}

						that.blocked_content_notification_shown = true;

						var blocked_content_notify_auto_shutdown_time = 3000;

						if( that.settings.blocked_content_notify_auto_shutdown_time )
						{
							blocked_content_notify_auto_shutdown_time = that.settings.blocked_content_notify_auto_shutdown_time;
						}

						setTimeout( function() {

							try {

								that.blocked_content_notification.style.opacity = 0;
								that.blocked_content_notification.style.display = 'block';

								map_animate({
									targets: that.blocked_content_notification,
									easing: 'easeInOutQuad',
									duration: 150,
									opacity: 1,
									complete: function(anim) {
									}
								} );

								if( that.blocked_content_notification.classList.contains( 'autoShutDown' ) )
								{
									setTimeout( function() {


										setTimeout( function() {
											that.blocked_content_notification.style.display = 'none';
										}, 150 );

										map_animate({
											targets: that.blocked_content_notification,
											easing: 'easeInOutQuad',
											duration: 150,
											opacity: 0,
											complete: function(anim) {
												that.blocked_content_notification.style.display = 'none';
											}
										} );

									}, blocked_content_notify_auto_shutdown_time );
								}
							}
							catch( error )
							{
								console.error( error );
							}

						}, 1000 );
					}
				}
			}
			else
			{
				if( that.blocked_content_notification )
				{

					setTimeout( function() {
						that.blocked_content_notification.style.display = 'none';
					}, 150 );

					map_animate({
						targets: that.blocked_content_notification,
						easing: 'easeInOutQuad',
						duration: 150,
						opacity: 0,
						complete: function(anim) {
							that.blocked_content_notification.style.display = 'none';
						}
					} );
				}
			}

			this.administratorNotices();

		}
		catch( error )
		{
			console.error( error );
		}
	},

	displayBar: function()
	{
		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function displayBar' );

			//for preserving scope
			var that = this;

			if( that.isBarHiddenByOthers() )
			{
				that.markBarHiddenByOthers();
				return;
			}

			that.bar_blocked = false;

			//animation
			var that_animation = that.bar_elm.getAttribute( 'data-animation' );

			var that_id_selector = '#' + that.bar_elm.getAttribute( 'id' );

			var animation_params = {
				targets: that_id_selector,
				easing: 'easeInOutQuad',
				duration: 1000
			};

			var y_value = '0vh';
			var x_value = '0vw';

			if( that.bar_elm.classList.contains( 'map_floating_banner' ) )
			{
				y_value = '3vh';
				x_value = '3vw';
			}

			var element = document.querySelector( that_id_selector );

			switch( that_animation )
			{
				case 'slide':

					if( element.className.includes( 'mapPositionBottom' ) )
					{
						element.style.bottom = '-100vh';
						animation_params['bottom'] = y_value;
					}
					else if( element.className.includes( 'mapPositionTop' ) )
					{
						element.style.top = '-100vh';
						animation_params['top'] = y_value;
					}
					else if( element.className.includes( 'mapPositionCenterLeft' ) )
					{
						element.style.left = '-100vw';
						animation_params['left'] = x_value;
					}
					else if( element.className.includes( 'mapPositionCenterCenter' ) )
					{
						element.style.top = '-100%';
						animation_params['top'] = '50%';
					}
					else if( element.className.includes( 'mapPositionCenterRight' ) )
					{
						element.style.right = '-100vw';
						animation_params['right'] = x_value;
					}

					element.style.display = 'block';

					map_animate(animation_params );
					break;

				case 'fade':
					element.style.opacity = '0';

					element.style.display = 'block';

					animation_params['opacity'] = '1';
					animation_params['duration'] = '500';

					map_animate(animation_params );

					break;

				case 'zoom':
					element.style.transform = 'scale(0)';

					element.style.display = 'block';

					animation_params['scale'] = '1';
					map_animate(animation_params );

					break;

				default: // no animation -> value = "none"
					element.style.display = 'block';

					break;
			}

			setTimeout( function() {
				if( !that.bar_blocked ) that.showagain_elm.style.display = 'none';
			}, 150 );

			map_animate({
				targets: that.showagain_elm,
				easing: 'easeInOutQuad',
				duration: 150,
				opacity: 0,
				complete: function( anim ) {
					if( !that.bar_blocked ) that.showagain_elm.style.display = 'none';
				}
			} );

			that.bar_open = true;
			that.dispatchConsentEvents( 'myagileprivacy_bar_shown' );

			//no scroll while the stylesheet is not applied yet
			that.bar_elm.focus( window.getComputedStyle( that.bar_elm ).position !== 'fixed' ? { preventScroll: true } : undefined );

			that.optimizeMobile();

		}
		catch( error )
		{
			console.error( error );
		}
	},

	isBarRendered: function()
	{
		var content = this.bar_elm.querySelector( '#my-agile-privacy-notification-content' );

		return this.bar_elm.getClientRects().length > 0 &&
			( !content || content.getClientRects().length > 0 );
	},

	//probes the bar synchronously: no frame is painted in between
	isBarHiddenByOthers: function()
	{
		try {

			if( this.bar_open ) return !this.isBarRendered();

			var previous = this.bar_elm.style.display;

			this.bar_elm.style.display = 'block';

			var hidden = !this.isBarRendered();

			this.bar_elm.style.display = previous;

			return hidden;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	markBarHiddenByOthers: function()
	{
		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function markBarHiddenByOthers' );

			if( this.bar_blocked ) return;

			var was_open = this.bar_open;

			this.bar_blocked = true;
			this.bar_open = false;

			map_animate_remove(this.bar_elm );
			map_animate_remove(this.showagain_elm );

			this.bar_elm.style.display = 'none';

			var this_showagain_tab = Boolean( this.settings.showagain_tab );

			if( !this_showagain_tab &&
				!document.querySelector( '.showConsentAgain:not(.map_custom_notify):not(.map_inline_notify)' ) )
			{
				this_showagain_tab = true;
			}

			if( this_showagain_tab )
			{
				this.showagain_elm.style.opacity = 1;
				this.showagain_elm.style.display = 'block';
			}

			if( was_open )
			{
				this.dispatchConsentEvents( 'myagileprivacy_bar_hidden' );
			}
		}
		catch( error )
		{
			console.error( error );
		}
	},

	openHiddenBannerHelp: function( trigger )
	{
		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function openHiddenBannerHelp' );

			//for preserving scope
			var that = this;

			var help = document.getElementById( 'map-hidden-banner-help' );

			if( !help ) return false;

			var dialog = help.querySelector( '.map-hidden-banner-help-dialog' );

			if( help.getAttribute( 'data-map-bound' ) !== '1' )
			{
				help.setAttribute( 'data-map-bound', '1' );

				help.querySelectorAll( '.map-hidden-banner-help-close, .map-hidden-banner-help-backdrop' ).forEach( function( $this ) {
					$this.addEventListener( 'click', function( e ) {
						e.preventDefault();
						that.closeHiddenBannerHelp();
					});
				});

				help.addEventListener( 'keydown', function( e ) {

					if( e.key === 'Escape' || e.key === 'Esc' )
					{
						e.preventDefault();
						that.closeHiddenBannerHelp();
						return;
					}

					if( e.key !== 'Tab' ) return;

					var buttons = dialog.querySelectorAll( 'button' );

					if( !buttons.length ) return;

					var first = buttons[0];
					var last = buttons[ buttons.length - 1 ];

					if( e.shiftKey && ( document.activeElement === first || document.activeElement === dialog ) )
					{
						e.preventDefault();
						last.focus();
					}
					else if( !e.shiftKey && document.activeElement === last )
					{
						e.preventDefault();
						first.focus();
					}
				});
			}

			that.hidden_help_return = trigger || document.activeElement;

			help.classList.add( 'map-show' );

			that.gpcMarkSync();

			dialog.focus();

			return true;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	closeHiddenBannerHelp: function()
	{
		try {

			var help = document.getElementById( 'map-hidden-banner-help' );

			if( help ) help.classList.remove( 'map-show' );

			this.gpcMarkSync();

			if( this.hidden_help_return && typeof this.hidden_help_return.focus === 'function' )
			{
				this.hidden_help_return.focus();
			}

			this.hidden_help_return = null;
		}
		catch( error )
		{
			console.error( error );
		}
	},

	hideBar: function()
	{
		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function hideBar' );

			//for preserving scope
			var that = this;

			var this_showagain_tab = Boolean( this.settings.showagain_tab );

			if( !this_showagain_tab &&
				!document.querySelector( '.showConsentAgain:not(.map_custom_notify):not(.map_inline_notify)' ) )
			{
				this_showagain_tab = true;
			}

			if( this_showagain_tab )
			{
				//show
				that.showagain_elm.style.opacity = 0;
				that.showagain_elm.style.display = 'block';

				map_animate({
					targets: this.showagain_elm,
					easing: 'easeInOutQuad',
					duration: 150,
					opacity: 1,
					complete: function(anim) {
					}
				} );
			}
			else
			{
				setTimeout( function() {
					that.showagain_elm.style.display = 'none';
				}, 150 );

				//hide
				map_animate({
					targets: this.showagain_elm,
					easing: 'easeInOutQuad',
					duration: 150,
					opacity: 0,
					complete: function(anim) {
						that.showagain_elm.style.display = 'none';
					}
				});
			}

			//hide
			//animation
			var that_animation = this.bar_elm.getAttribute( 'data-animation' );

			var that_id_selector = '#' + this.bar_elm.getAttribute( 'id' );

			// the hiding runs up to 700 ms: a banner shown again waits for it
			this.bar_hide_until = Date.now() + 800;

			setTimeout( function() {
				MAP.bar_elm.style.display = 'none';
			}, 150 );

			var animation_params = {
				targets: that_id_selector,
				easing: 'easeInOutQuad',
				duration: 700,
				complete: function( anim ) {
					MAP.bar_elm.style.display = 'none';
				}
			};

			switch( that_animation )
			{
				case 'slide':

					if( this.bar_elm.className.includes( 'mapPositionBottom' ) )
					{
						animation_params['bottom'] = '-100vh';
					}
					else if( this.bar_elm.className.includes( 'mapPositionTop' ) )
					{
						animation_params['top'] = '-100vh';
					}
					else if( this.bar_elm.className.includes( 'mapPositionCenterLeft' ) )
					{
						animation_params['left'] = '-100vw';
					}
					else if( this.bar_elm.className.includes( 'mapPositionCenterCenter' ) )
					{
						animation_params['top'] = '-100%';
					}
					else if( this.bar_elm.className.includes( 'mapPositionCenterRight' ) )
					{
						animation_params['right'] = '-100vw';
					}

					map_animate(animation_params );
					break;

				case 'fade':

					animation_params['opacity'] = '0';
					animation_params['duration'] = '500';

					map_animate(animation_params );

					break;

				case 'zoom':

					animation_params['scale'] = '0';
					map_animate(animation_params );


					break;

				default: // no animation -> value = "none"
					this.bar_elm.style.display = 'none';

					break;
			}

			// a bar that was never displayed is not being hidden by anyone
			var was_open = this.bar_open;

			this.bar_open = false;

			if( was_open )
			{
				this.dispatchConsentEvents( 'myagileprivacy_bar_hidden' );
			}

			(async() => {

				while( !MAP_SYS.map_document_load )
				{
					//MapLogger.log( 'not defined yet' );
					await new Promise( resolve => setTimeout( resolve, 10 ) );
				}

				await MAP.iabAcceptSettled();

				// a banner shown again in the meantime keeps its interface
				if( MAP.bar_open === true ) return;

				if( typeof window.MAPIABTCF_hideCMPUI === 'function' )
				{
					window.MAPIABTCF_hideCMPUI();
				}

			})();

		}
		catch( error )
		{
			console.error( error );
		}
	},


	optimizeMobile: function()
	{
		//for preserving scope
		var that = this;
		var _optimize = function( relaunch ) {

			try
			{
				if( that.bar_open )
				{
					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'optimizing for mobile view' );
					if( that.isNarrowViewport() )
					{
						that.map_notification_message.classList.add( 'extraNarrow' );

						//map_flex and extraNarrow are tied attributes
						if( !that.map_notification_message.classList.contains( 'map-iab-context' ) )
						{
							that.map_notification_message.classList.remove( 'map_flex' );
						}
					}
					else
					{
						that.map_notification_message.classList.remove( 'extraNarrow' );

						if( !that.map_notification_message.classList.contains( 'map-iab-context' ) )
						{
							that.map_notification_message.classList.add( 'map_flex' );
						}
					}

					that.layoutConsentButtons();
					that.capNotificationMessage();
				}
				that.setOverflowMaxHeight();

				//second-layer image (wprocket)
				document.querySelectorAll( '.map-modal-body img' ).forEach( function( img ) {
					img.style.width = "unset!important";
					img.style.height = "unset!important";
				});

				if( relaunch )
				{
					setTimeout( function() { _optimize( false ); }, 500 );
				}
			}
			catch( error )
			{
				console.error( error );
			}
		};
		setTimeout( function() { _optimize( true ); }, 1 );
	},

	//three, two or one consent buttons per row on narrow screens, all of the same size
	layoutConsentButtons: function()
	{
		//for preserving scope
		var that = this;

		try
		{
			var container = that.bar_elm ? that.bar_elm.querySelector( '.map_notification_container' ) : null;

			if( !container || container.clientWidth == 0 ) return;

			var buttons = [];

			for( var i = 0; i < container.children.length; i++ )
			{
				if( container.children[i].tagName == 'A' ) buttons.push( container.children[i] );
			}

			container.classList.remove( 'map-buttons-two-rows', 'map-buttons-stacked' );

			if( !that.isNarrowViewport() || buttons.length != 3 ) return;

			var container_style = window.getComputedStyle( container );
			var gap = parseFloat( container_style.columnGap ) || 0;
			var available = container.clientWidth - ( parseFloat( container_style.paddingLeft ) || 0 ) - ( parseFloat( container_style.paddingRight ) || 0 );
			var widest = 0;

			buttons.forEach( function( button ) {
				button.style.setProperty( 'white-space', 'nowrap', 'important' );
				button.style.setProperty( 'width', 'max-content', 'important' );
				widest = Math.max( widest, button.offsetWidth );
				button.style.removeProperty( 'white-space' );
				button.style.removeProperty( 'width' );
			});

			if( widest > ( available - gap ) / 2 + 0.5 )
			{
				container.classList.add( 'map-buttons-stacked' );
			}
			else if( widest > ( available - 2 * gap ) / 3 + 0.5 )
			{
				container.classList.add( 'map-buttons-two-rows' );
			}

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'consent buttons layout: available=' + available + ', widest=' + widest + ', classes=' + container.className );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//same threshold as the stylesheet
	isNarrowViewport: function()
	{
		return window.matchMedia ? window.matchMedia( '(max-width: 450px)' ).matches : ( window.innerWidth <= 450 );
	},

	//same threshold as the stylesheet
	isShortViewport: function()
	{
		return window.matchMedia ? window.matchMedia( '(max-height: 500px)' ).matches : ( window.innerHeight <= 500 );
	},

	//the banner fits the screen: on narrow or short screens the text shows four whole lines at most and scrolls, the policy links stay visible
	capNotificationMessage: function()
	{
		//for preserving scope
		var that = this;

		try
		{
			var message = that.map_notification_message;

			if( !message || !that.bar_elm ) return;

			var is_compact = that.isNarrowViewport() || that.isShortViewport();
			var links = that.bar_elm.querySelector( '.map-modal-cookie-policy-link' );

			if( links && is_compact && links.parentNode === message ) message.parentNode.insertBefore( links, message.nextSibling );
			if( links && !is_compact && links.parentNode !== message ) message.appendChild( links );

			var previous_scroll = message.scrollTop;

			that.bar_elm.style.removeProperty( 'max-height' );
			that.bar_elm.style.removeProperty( 'overflow-y' );
			message.style.removeProperty( 'max-height' );

			var message_style = window.getComputedStyle( message );
			var line = parseFloat( message_style.lineHeight );

			if( !( line > 0 ) ) line = ( parseFloat( message_style.fontSize ) || 15 ) * 1.4;

			var viewport_height = window.innerHeight;

			//a floating banner keeps 3vh from the edge
			var limit = Math.floor( viewport_height * ( that.bar_elm.classList.contains( 'map_floating_banner' ) ? 0.94 : 1 ) );
			var room = limit - ( that.bar_elm.offsetHeight - message.offsetHeight );
			var cap = null;

			if( is_compact )
			{
				cap = Math.min( 4 * line, viewport_height * 0.3, room );
			}
			else if( message.scrollHeight > room )
			{
				cap = room;
			}

			if( cap === null )
			{
				message.classList.remove( 'map-scroll' );
			}
			else
			{
				cap = Math.max( line, Math.floor( cap / line + 0.01 ) * line );
				message.style.setProperty( 'max-height', cap + 'px', 'important' );
				message.classList.add( 'map-scroll' );
			}

			if( that.message_cap !== cap )
			{
				message.scrollTop = 0;
				that.message_cap = cap;
			}
			else
			{
				message.scrollTop = previous_scroll;
			}

			//last resort: the whole banner scrolls rather than leave the screen
			if( that.bar_elm.offsetHeight > limit )
			{
				that.bar_elm.style.setProperty( 'max-height', limit + 'px', 'important' );
				that.bar_elm.style.setProperty( 'overflow-y', 'auto', 'important' );
			}

			that.updateMessageScrollState();

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'notification message cap: line=' + line + ', cap=' + cap + ', content=' + message.scrollHeight );
		}
		catch( error )
		{
			console.error( error );
		}
	},

	//keyboard access and the fade follow the text that is still hidden
	updateMessageScrollState: function()
	{
		var message = this.map_notification_message;

		if( !message ) return;

		if( !message.classList.contains( 'map-scroll' ) )
		{
			if( document.activeElement === message ) this.bar_elm.focus();

			message.removeAttribute( 'tabindex' );
			message.classList.remove( 'map-more' );

			return;
		}

		var scrolls = message.scrollHeight > message.clientHeight + 1;

		if( scrolls )
		{
			message.setAttribute( 'tabindex', '0' );
		}
		else
		{
			if( document.activeElement === message ) this.bar_elm.focus();

			message.removeAttribute( 'tabindex' );
		}

		message.classList.toggle( 'map-more', scrolls && message.scrollTop + message.clientHeight < message.scrollHeight - 2 );
	},

	accept_close: function()
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function accept_close' );

			MAP_Cookie.set( MAP_ACCEPTED_ALL_COOKIE_NAME, '1', MAP_SYS.map_cookie_expire );
			that.writeRefusalMark( null );

			if( typeof window.CookieShield?.resetAcceptedAllCache === "function" )
			{
				window.CookieShield.resetAcceptedAllCache();
			}

			that.updateSomeConsentGivenStatus();

			//animation
			var that_animation = this.bar_elm.getAttribute( 'data-animation' );

			var that_id_selector = '#' + this.bar_elm.getAttribute( 'id' );

			var animation_params = {
				targets: that_id_selector,
				easing: 'easeInOutQuad',
				duration: 700,
				complete: function( anim ) {
					MAP.bar_elm.style.display = 'none';

				}
			};

			switch( that_animation )
			{
				case 'slide':
					if( this.bar_elm.className.includes( 'mapPositionBottom' ) ) {
						animation_params['bottom'] = '-100vh';
					}
					else if( this.bar_elm.className.includes( 'mapPositionTop' ) ) {
						animation_params['top'] = '-100vh';
					}
					else if( this.bar_elm.className.includes( 'mapPositionCenterLeft' ) ) {
						animation_params['left'] = '-100vw';
					}
					else if( this.bar_elm.className.includes( 'mapPositionCenterCenter' ) ) {
						animation_params['top'] = '-100%';
					}
					else if( this.bar_elm.className.includes( 'mapPositionCenterRight' ) ) {
						animation_params['right'] = '-100vw';
					}

					map_animate(animation_params );
				break;

				case 'fade':

					animation_params['opacity'] = '0';
					animation_params['duration'] = '500';

					map_animate(animation_params );

				break;

				case 'zoom':

					animation_params['scale'] = '0';
					map_animate(animation_params );

				break;

				default: // no animation -> value = "none"
					this.bar_elm.style.display = 'none';
				break;
			}

			that.bar_open = false;
			that.dispatchConsentEvents( 'myagileprivacy_bar_hidden' );

			var this_showagain_tab = Boolean( that.settings.showagain_tab );

			if( !this_showagain_tab &&
				!document.querySelector( '.showConsentAgain:not(.map_custom_notify):not(.map_inline_notify)' ) )
			{
				this_showagain_tab = true;
			}

			if( this_showagain_tab )
			{
				that.showagain_elm.style.opacity = 0;
				that.showagain_elm.style.display = 'block';

				map_animate({
					targets: that.showagain_elm,
					easing: 'easeInOutQuad',
					duration: 150,
					opacity: 1,
					complete: function(anim) {
					}
				} );
			}

			that.tryToUnblockScripts( true, null );

			(async() => {

				while( !MAP_SYS.map_document_load )
				{
					//MapLogger.log( 'not defined yet' );
					await new Promise( resolve => setTimeout( resolve, 10 ) );
				}

				await MAP.iabAcceptSettled();

				if( typeof window.MAPIABTCF_hideCMPUI === 'function' )
				{
					window.MAPIABTCF_hideCMPUI();
				}

			})();

			return false;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	reject_close: function()
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function reject_close' );

			// the banner's refusal takes the place of an «accept all» of the advertising partners still on its way
			that.iabGestureNext();

			MAP_Cookie.set( MAP_ACCEPTED_ALL_COOKIE_NAME, '-1', MAP_SYS.map_cookie_expire );
			MAP_Cookie.set( MAP_ACCEPTED_SOMETHING_COOKIE_NAME, '-1', MAP_SYS.map_cookie_expire );
			that.writeRefusalMark( 'r', true );

			// a refusal of everything: on the next page the module realigns to the refused choice
			if( MAP_Cookie.exists( map_iab_optin_name() ) ) that.dropCookie( map_iab_optin_name() );

			if( typeof window.CookieShield?.resetAcceptedAllCache === "function" )
			{
				window.CookieShield.resetAcceptedAllCache();
			}

			that.updateSomeConsentGivenStatus();

			//animation
			var that_animation = that.bar_elm.getAttribute( 'data-animation' );

			var that_id_selector = '#' + that.bar_elm.getAttribute( 'id' );

			var animation_params = {
				targets: that_id_selector,
				easing: 'easeInOutQuad',
				duration: 700,
				complete: function( anim ) {
					MAP.bar_elm.style.display = 'none';
				}
			};

			switch( that_animation )
			{
				case 'slide':

					if( that.bar_elm.className.includes( 'mapPositionBottom' ) )
					{
						animation_params['bottom'] = '-100vh';
					}
					else if( that.bar_elm.className.includes( 'mapPositionTop' ) )
					{
						animation_params['top'] = '-100vh';
					}
					else if( that.bar_elm.className.includes( 'mapPositionCenterLeft' ) )
					{
						animation_params['left'] = '-100vw';
					}
					else if( that.bar_elm.className.includes( 'mapPositionCenterRight' ) )
					{
						animation_params['right'] = '-100vw';
					}

					map_animate(animation_params );
					break;

				case 'fade':

					animation_params['opacity'] = '0';
					animation_params['duration'] = '500';

					map_animate(animation_params );

					break;

				case 'zoom':

					animation_params['scale'] = '0';
					map_animate(animation_params );


					break;

				default: // no animation -> value = "none"
					that.bar_elm.style.display = 'none';

					break;
			}

			that.bar_open = false;
			that.dispatchConsentEvents( 'myagileprivacy_bar_hidden' );

			var this_showagain_tab = Boolean( that.settings.showagain_tab );

			if( !this_showagain_tab &&
				!document.querySelector( '.showConsentAgain:not(.map_custom_notify):not(.map_inline_notify)' ) )
			{
				this_showagain_tab = true;
			}

			if( this_showagain_tab )
			{
				that.showagain_elm.style.opacity = 0;
				that.showagain_elm.style.display = 'block';

				map_animate({
					targets: that.showagain_elm,
					easing: 'easeInOutQuad',
					duration: 150,
					opacity: 1,
					complete: function(anim) {
					}
				} );
			}

			that.tryToUnblockScripts( true, null );

			setTimeout( function() {
				that.checkBlockedContent();
			}, 200 );

			(async() => {

				while( !MAP_SYS.map_document_load )
				{
					//MapLogger.log( 'not defined yet' );
					await new Promise( resolve => setTimeout( resolve, 10 ) );
				}

				await MAP.iabAcceptSettled();

				if( typeof window.MAPIABTCF_hideCMPUI === 'function' )
				{
					window.MAPIABTCF_hideCMPUI();
				}

			})();

			return false;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	tryToUnblockScripts: function( from_user_interaction = false, cookieNameReference = null )
	{
		try {

			let need_reload = false;
			let do_calc_need_reload = false;

			if( from_user_interaction )
			{
				do_calc_need_reload = true;
			}

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + `tryToUnblockScripts from_user_interaction=${from_user_interaction}` );

			//for preserving scope
			var that = this;

			var once_functions_to_execute = [];

			var $map_cookie_description_wrapper = that.settingsModal.querySelectorAll( '.map_cookie_description_wrapper' );

			$map_cookie_description_wrapper.forEach( function( $this ) {

				var baseIndex = $this.getAttribute('data-cookie-baseindex');
				var cookieName = 'map_cookie_' + baseIndex + MAP_POSTFIX;
				var api_key = $this.getAttribute('data-cookie-api-key');

				var consent = that.entryConsent( $this );
				var cookieValue = consent.cookieValue;

				if( $this.classList &&
					do_calc_need_reload &&
					$this.classList.contains( 'map_page_reload_on_user_consent' ) &&
					cookieName == cookieNameReference &&
					MAP_Cookie.read( cookieName ) == '1' )
				{
					need_reload = true;
				}

				if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'debug ' + api_key + ' ' + cookieName + ' ' + cookieValue );

				var always_on = consent.always_on;
				var activate_anyway = consent.activate_anyway;
				var accepted_all = consent.accepted_all;

				if( consent.ok )
				{
					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + '-->activating api_key=' + api_key + ' cookieName=' + cookieName + ' cookieValue=' + cookieValue + ' always_on=' + always_on + ' accepted_all=' + accepted_all );

					if( activate_anyway )
					{
						$this.classList.add( '_is_activated_anyway' );
					}
					else
					{
						$this.classList.add( '_is_activated' );
					}

					var jq_pending = that.entryPendingScripts( $this, baseIndex, api_key );
					var jq_held = MAP_JQ_WAIT.held( jq_pending );
					var jq_hold = !jq_held && MAP_JQ_WAIT.needs( jq_pending );
					var run_scripts = !jq_held && !jq_hold;

					//only the service scripts that use the delayed jQuery wait for it
					var twin_inline = that.pixelTwinInline( api_key );
					var twin_jq = twin_inline.filter( function( n ) { return MAP_JQ_WAIT.needs( [ n ] ); } );
					var twin_now = twin_inline.filter( function( n ) { return twin_jq.indexOf( n ) < 0; } );

					if( run_scripts )
					{
						that.unblockEntryCode( $this, baseIndex );
					}

					if( !!api_key )
					{
						//bof custom notify
						var $custom_ref = document.querySelectorAll( '.map_custom_notify.map_api_key_' + api_key );

						$custom_ref.forEach( function( $_this ){

							if( $_this )
							{
								var on_unblock_remove_class = $_this.getAttribute( 'data-on-unblock-remove-class' );

								if( on_unblock_remove_class )
								{
									var $the_blocked_content = document.querySelectorAll( '.my_agile_privacy_activate[data-cookie-api-key="' + api_key + '"]' );

									$the_blocked_content.forEach( $thisent => $thisent.classList.remove( on_unblock_remove_class ) );
								}

								$_this.remove();
							}
						});

						//eof custom notify

						if( run_scripts )
						{
							that.unblockEntryScripts( api_key, once_functions_to_execute, twin_now );
						}
						else if( twin_now.length )
						{
							that.unblockEntryScripts( null, once_functions_to_execute, twin_now );
						}

						if( twin_jq.length )
						{
							that.holdTwinInline( $this, api_key, twin_jq );
						}

						var $iframe_src_blocked = document.querySelectorAll( 'iframe.my_agile_privacy_activate.autoscan_mode.iframe_src_blocked[data-cookie-api-key="'+api_key+'"]' );

						var $css_href_blocked = document.querySelectorAll( 'link.my_agile_privacy_activate.autoscan_mode.css_href_blocked[data-cookie-api-key="'+api_key+'"]' );

						var $img_src_blocked = document.querySelectorAll( 'img.my_agile_privacy_activate.autoscan_mode.img_src_blocked[data-cookie-api-key="'+api_key+'"], img[unblocked_src][data-cookie-api-key="'+api_key+'"]:not(._is_activated), img[unblocked_srcset][data-cookie-api-key="'+api_key+'"]:not(._is_activated)' );

						if( !!$iframe_src_blocked && $iframe_src_blocked?.length )
						{
							$iframe_src_blocked.forEach( function( $_this ) {

								if( !$_this.classList.contains( '_is_activated' ) )
								{
									$_this.classList.add( '_is_activated' );

									$_this.setAttribute( 'src', $_this.getAttribute( 'unblocked_src' ) );

									$_this.style.display = 'block';

									var $ref = document.querySelectorAll( '.map_inline_notify[data-cookie-api-key="' + api_key + '"]');

									if( !!$ref && $ref?.length )
									{
										$ref.forEach( function( $_ref ) {
											$_ref.remove();
										});
									}
								}
							});
						}

						if( !!$css_href_blocked && $css_href_blocked?.length )
						{
							$css_href_blocked.forEach( function( $_this ) {

								if( !$_this.classList.contains( '_is_activated' ) )
								{
									$_this.classList.add( '_is_activated' );

									$_this.setAttribute( 'href', $_this.getAttribute( 'unblocked_href' ) );
								}
							});
						}

						if( !!$img_src_blocked && $img_src_blocked?.length )
						{
							$img_src_blocked.forEach( function( $_this ) {

								if( !$_this.classList.contains( '_is_activated' ) )
								{
									$_this.classList.add( '_is_activated' );

									var $picture = $_this.parentElement;

									if( !!$picture && $picture.tagName === 'PICTURE' )
									{
										$picture.querySelectorAll( 'source[unblocked_srcset]' ).forEach( function( $_source ) {

											if( $_source.hasAttribute( 'unblocked_sizes' ) )
											{
												$_source.setAttribute( 'sizes', $_source.getAttribute( 'unblocked_sizes' ) );
											}

											$_source.setAttribute( 'srcset', $_source.getAttribute( 'unblocked_srcset' ) );
										});
									}

									if( $_this.hasAttribute( 'unblocked_sizes' ) )
									{
										$_this.setAttribute( 'sizes', $_this.getAttribute( 'unblocked_sizes' ) );
									}

									if( $_this.hasAttribute( 'unblocked_srcset' ) )
									{
										$_this.setAttribute( 'srcset', $_this.getAttribute( 'unblocked_srcset' ) );
									}

									if( $_this.getAttribute( 'unblocked_src' ) )
									{
										$_this.setAttribute( 'src', $_this.getAttribute( 'unblocked_src' ) );
									}
								}
							});
						}
					}

					if( jq_hold )
					{
						that.holdEntry( $this, baseIndex, api_key, jq_pending );
					}
				}
				else
				{
					$this.classList.remove( '_is_activated' );

					that.entryPendingScripts( $this, baseIndex, api_key ).forEach( function( n ) { n.classList.remove( '_map_jq_wait' ); } );
					that.pixelTwinInline( api_key, true ).forEach( function( n ) { n.classList.remove( '_map_jq_wait' ); } );
				}

			});

			if( need_reload )
			{
				that.reloadPage();
			}

			//execution of once custom patch functions
			once_functions_to_execute.forEach( function(v) {
				setTimeout( function() {
					window[v]();
				}, 1000 );
			});

			setTimeout( function() {
				that.checkBlockedContent();
			}, 500 );

			setTimeout( function() {
				var event = new Event('MAP_PRIVACY_CHANGE');
				document.body.dispatchEvent(event);
			}, 100 );

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//consent of a preferences entry
	entryConsent: function( $this )
	{
		var baseIndex = $this.getAttribute('data-cookie-baseindex');
		var cookieName = 'map_cookie_' + baseIndex + MAP_POSTFIX;
		var api_key = $this.getAttribute('data-cookie-api-key');

		var cookieValue = MAP_Cookie.read( cookieName );

		var always_on = false;
		var activate_anyway = false;

		if( $this.classList.contains( '_always_on' ) )
		{
			always_on = true;
		}

		//advanced consent mode ga4
		if( api_key == 'google_analytics' &&
			typeof map_full_config !== 'undefined' &&
			typeof map_full_config.cookie_api_key_not_to_block !== 'undefined'
			&& map_full_config?.cookie_api_key_not_to_block?.includes( 'google_analytics' )
		)
		{
			activate_anyway = true;
		}

		var accepted_all = false;

		if( ( MAP_Cookie.exists( MAP_ACCEPTED_ALL_COOKIE_NAME ) && MAP_Cookie.read( MAP_ACCEPTED_ALL_COOKIE_NAME ) == '1' ) )
		{
			accepted_all = true;
		}

		var chosen = ( cookieValue == "1" );

		var why = map_implicit_consent_void();

		// under the opt-out only the necessary services and the exceptions
		if( why === 'optout' )
		{
			accepted_all = false;
			chosen = chosen && map_optout_excepted( 'c' + baseIndex );
		}

		// a consent set aside by the signal or by a refusal applied again, or held until the zone is known, grants only the necessary services
		if( why === 'gpc' || why === 'reapply' )
		{
			accepted_all = false;
			chosen = false;
		}

		return {
			ok: ( chosen || always_on || activate_anyway || accepted_all ),
			cookieValue: cookieValue,
			always_on: always_on,
			activate_anyway: activate_anyway,
			accepted_all: accepted_all
		};
	},

	//held script nodes of an entry not yet run
	entryPendingScripts: function( $this, baseIndex, api_key )
	{
		var list = [];

		try {
			var sel = [];

			if( $this.classList.contains( '_with_code' ) )
			{
				sel.push( 'script.my_agile_privacy_activate._js_noscript_type_mode[data-cookie-baseindex="'+baseIndex+'"]' );
				sel.push( 'textarea.my_agile_privacy_activate._raw_type_mode[data-cookie-baseindex="'+baseIndex+'"]' );
			}

			if( !!api_key )
			{
				sel.push( 'script.my_agile_privacy_activate.autoscan_mode.map_src_script_blocked[data-cookie-api-key="'+api_key+'"]' );
				sel.push( 'script.my_agile_privacy_activate.autoscan_mode.map_inline_script_blocked[data-cookie-api-key="'+api_key+'"]' );
			}

			if( sel.length )
			{
				document.querySelectorAll( sel.join( ', ' ) ).forEach( function( n ) {
					if( !n.classList.contains( '_is_activated' ) ) list.push( n );
				});
			}
		}
		catch( error )
		{
			console.debug( error );
		}

		return list;
	},

	//held inline scripts tied to a My Agile Pixel channel
	pixelTwinInline: function( api_key, with_queued )
	{
		var out = [];

		try {
			var twins = { 'my_agile_pixel_fbq': 'facebook_remarketing', 'my_agile_pixel_ga': 'google_analytics', 'my_agile_pixel_tiktok': 'tik_tok' };
			var twin = ( typeof api_key === 'string' && Object.prototype.hasOwnProperty.call( twins, api_key ) ) ? twins[ api_key ] : null;
			var cfg = ( typeof map_full_config !== 'undefined' && map_full_config && typeof map_full_config === 'object' ) ? map_full_config : null;

			if( !twin || !cfg ) return out;

			var silent = cfg.cookie_api_key_remote_id_map_blocked_without_notification;
			var active = cfg.cookie_api_key_remote_id_map_active;

			if( !silent || typeof silent !== 'object' || !silent[ twin ] ) return out;
			if( active && typeof active === 'object' && active[ twin ] ) return out;
			if( !document.querySelector( 'script.map_inline_script_blocked[data-cookie-api-key="' + api_key + '"]' ) ) return out;

			document.querySelectorAll( 'script.my_agile_privacy_activate.autoscan_mode.map_inline_script_blocked[data-cookie-api-key="' + twin + '"]' ).forEach( function( n ) {
				if( !n.classList.contains( '_is_activated' ) && ( with_queued || !n.classList.contains( '_map_jq_wait' ) ) ) out.push( n );
			});
		}
		catch( error )
		{
			console.debug( error );
		}

		return out;
	},

	//runs the service scripts of a My Agile Pixel channel when the page's jQuery is there
	holdTwinInline: function( $this, api_key, nodes )
	{
		var that = this;

		MAP_JQ_WAIT.hold( {
			nodes: nodes,
			consent: function() { return that.entryConsent( $this ).ok; },
			run: function() {
				var once_functions_to_execute = [];

				that.unblockEntryScripts( null, once_functions_to_execute, that.pixelTwinInline( api_key ) );

				once_functions_to_execute.forEach( function(v) {
					setTimeout( function() {
						window[v]();
					}, 1000 );
				});
			}
		} );
	},

	//runs an entry's scripts when the page's jQuery is there
	holdEntry: function( $this, baseIndex, api_key, nodes )
	{
		var that = this;

		MAP_JQ_WAIT.hold( {
			nodes: nodes,
			consent: function() { return that.entryConsent( $this ).ok; },
			run: function() {
				var once_functions_to_execute = [];

				that.unblockEntryCode( $this, baseIndex );

				if( !!api_key )
				{
					that.unblockEntryScripts( api_key, once_functions_to_execute, that.pixelTwinInline( api_key ) );
				}

				once_functions_to_execute.forEach( function(v) {
					setTimeout( function() {
						window[v]();
					}, 1000 );
				});
			},
			drop: function() { that.checkBlockedContent(); }
		} );
	},

	//custom code of an entry
	unblockEntryCode: function( $this, baseIndex )
	{
		if( $this.classList.contains( '_with_code' ) )
		{
			var $the_script = document.querySelector( 'script.my_agile_privacy_activate._js_noscript_type_mode[data-cookie-baseindex="'+baseIndex+'"]' );

			var $the_raw_script = document.querySelector( 'textarea.my_agile_privacy_activate._raw_type_mode[data-cookie-baseindex="'+baseIndex+'"]' );

			if( $the_script )
			{
				if( !$the_script.classList.contains( '_is_activated' ) )
				{
					$the_script.classList.add( '_is_activated' );

					var script = document.createElement( 'script' );
					script.className = '_is_activated';
					script.innerHTML = $the_script.innerHTML;

					if( MAP_SYS?.map_debug ) MapLogger.debug( script.innerHTML );

					MAP_WRITE_REPLAY.run( null, script, false, function() { document.head.appendChild( script ); } );
				}
			}

			if( $the_raw_script )
			{
				if( !$the_raw_script.classList.contains( '_is_activated' ) )
				{
					$the_raw_script.classList.add( '_is_activated' );

					var the_raw_script = $the_raw_script.value;

					if( MAP_SYS?.map_debug ) MapLogger.debug( the_raw_script );

					var range = document.createRange();
					range.selectNode( document.getElementsByTagName("body")[0] );
					var documentFragment = range.createContextualFragment( the_raw_script );
					MAP_WRITE_REPLAY.fragment( documentFragment, function() { document.body.appendChild( documentFragment ); } );
				}

			}
		}
	},

	//held scripts of a service key
	unblockEntryScripts: function( api_key, once_functions_to_execute, extra_inline )
	{
		var $map_src_script_blocked = api_key ? document.querySelectorAll( 'script.my_agile_privacy_activate.autoscan_mode.map_src_script_blocked[data-cookie-api-key="'+api_key+'"]' ) : [];

		var $map_inline_script_blocked = api_key ? Array.prototype.slice.call( document.querySelectorAll( 'script.my_agile_privacy_activate.autoscan_mode.map_inline_script_blocked[data-cookie-api-key="'+api_key+'"]' ) ) : [];

		var extra = Array.isArray( extra_inline ) ? extra_inline : [];

		//extra inline scripts run first
		var extra_wait = extra.some( function( n ) { return n.classList.contains( 'mapWait' ); } );

		$map_inline_script_blocked = extra.concat( $map_inline_script_blocked );

		//a clone keeps the browser's own record of whether the node already ran
		var runnable = function( n ) {
			if( extra.indexOf( n ) < 0 || ( typeof CookieShield === 'object' && CookieShield && typeof CookieShield.isHeldBeforeRun === 'function' && CookieShield.isHeldBeforeRun( n ) ) )
			{
				var s = document.createElement( 'script' );
				s.innerHTML = n.innerHTML;
				return s;
			}

			var c = n.cloneNode( true );
			while( c.attributes.length ) c.removeAttribute( c.attributes[ 0 ].name );
			return c;
		};

		var do_trigger_dom_content_loaded_event = false;

		if( !!$map_src_script_blocked && $map_src_script_blocked?.length )
		{
			$map_src_script_blocked.forEach( function( $_this ) {

				let old_script_type = $_this.getAttribute( 'data-map-held-type' ) || $_this.getAttribute( 'type' );
				let new_script_type = 'text/javascript';

				if( typeof old_script_type !== 'undefined' &&
					old_script_type &&
					old_script_type == 'module' )
				{
					new_script_type = 'module';
				}

				if( !$_this.classList.contains( '_is_activated' ) )
				{
					$_this.classList.add( '_is_activated' );

					if( $_this.classList.contains( 'custom_patch_apply' ) )
					{
						var classes = $_this.className.split(' ');

						classes.forEach( function(v) {
							if(v && v != '' && v.startsWith('map_trigger_custom_patch_') && typeof window[v] === 'function') {
								setTimeout( function() {
									window[v]();
								}, 4000 );
							}
						});
					}

					if( $_this.classList.contains( 'once_custom_patch_apply' ) )
					{
						var classes = $_this.className.split(' ');

						classes.forEach( function(v) {
							if(v && v != '' && v.startsWith('map_trigger_custom_patch_') && typeof window[v] === 'function') {
								if( !once_functions_to_execute.includes( v )) {
									once_functions_to_execute.push( v );
								}
							}
						});
					}

					if( $_this.classList.contains( 'mapWait' ) )
					{
						do_trigger_dom_content_loaded_event = true;

						setTimeout( function() {

							//prevent block using createElementBackup
							var script = ( typeof document.createElementBackup === 'function' )
							    ? document.createElementBackup( 'script' )
							    : document.createElement( 'script' );

							script.className = '_is_activated';
							script.setAttribute( 'type',new_script_type );

							script = cloneNodeAttributeToAnother( $_this, script );

							var blocked_src = $_this.getAttribute( 'unblocked_src' );

							if( blocked_src )
							{
								script.src = blocked_src;
							}

							MAP_WRITE_REPLAY.run( $_this, script, true, function() { $_this.insertAdjacentElement( 'afterend', script ); } );

							$_this.classList.add( '_is_activated' );

						}, 1000);
					}
					else
					{
						//prevent block using createElementBackup
						var script = ( typeof document.createElementBackup === 'function' )
						    ? document.createElementBackup( 'script' )
						    : document.createElement( 'script' );

						script.className = '_is_activated';
						script.setAttribute( 'type',new_script_type );

						script = cloneNodeAttributeToAnother( $_this, script );

						var blocked_src = $_this.getAttribute( 'unblocked_src' );

						if( blocked_src )
						{
							script.src = blocked_src;
						}

						MAP_WRITE_REPLAY.run( $_this, script, true, function() { $_this.insertAdjacentElement( 'afterend', script ); } );
					}
				}

			});

		}

		if( !!$map_inline_script_blocked && $map_inline_script_blocked?.length )
		{
			$map_inline_script_blocked.forEach( function( $_this ) {

				if( !$_this.classList.contains( '_is_activated' ) )
				{
					$_this.classList.add( '_is_activated' );

					if( $_this.classList.contains( 'custom_patch_apply' ) )
					{
						var classes = $_this.className.split(' ');

						classes.forEach( function(v) {
							if( v && v != '' && v.startsWith('map_trigger_custom_patch_') && typeof window[v] === 'function' )
							{
								setTimeout( function() {
									window[v]();
								}, 2200);
							}
						});
					}

					if( $_this.classList.contains( 'once_custom_patch_apply' ) )
					{
						var classes = $_this.className.split(' ');

						classes.forEach( function(v) {
							if( v && v != '' && v.startsWith('map_trigger_custom_patch_') && typeof window[v] === 'function' )
							{
								if(!once_functions_to_execute.includes( v )) {
									once_functions_to_execute.push( v );
								}
							}
						});
					}

					if( $_this.classList.contains( 'mapWait' ) || ( extra_wait && extra.indexOf( $_this ) < 0 ) )
					{
						if( $_this.classList.contains( 'mapWait' ) ) do_trigger_dom_content_loaded_event = true;

						setTimeout( function() {
							var script = runnable( $_this );
							script.className = '_is_activated';

							if( MAP_SYS?.map_debug ) MapLogger.debug( script.innerHTML );

							MAP_WRITE_REPLAY.run( $_this, script, false, function() { document.head.appendChild( script ); } );

							$_this.classList.add( '_is_activated' );

						}, 1000);
					}
					else
					{
						var script = runnable( $_this );
						script.className = '_is_activated';

						if( MAP_SYS?.map_debug ) MapLogger.debug( script.innerHTML );

						MAP_WRITE_REPLAY.run( $_this, script, false, function() { document.head.appendChild( script ); } );
					}
				}

			});

		}

		if( do_trigger_dom_content_loaded_event )
		{
			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggering do_trigger_dom_content_loaded_event' );

			var count = 0;
			var replica = MAP_DCL_REPLICA.arm();

			var timerId = setInterval(function () {
			  count++;
			  if( count >= 3 )
			  {
			    clearInterval( timerId );
			  }

			  if( replica.on && replica.active() )
			  {
			    try { replica.tick(); } catch( e ) { console.debug( e ); }
			  }
			  else
			  {
			    document.dispatchEvent( new Event( 'DOMContentLoaded' ) );
			  }

			  if( count >= 3 )
			  {
			    replica.done();
			  }
			}, 1100);
		}
	},

	//init user preferences and bind events, unless only_init_status
	userPreferenceInit: function( only_init_status = false )
	{
		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'userPreferenceInit only_init_status='+only_init_status );

			//for preserving scope
			var that = this;

			if( !that.settingsModal ) return;

			//init part (cookie consent)
			that.settingsModal.querySelectorAll( '.map-user-preference-checkbox' ).forEach( function( $this ) {

				var cookieName = 'map_cookie_' + $this.getAttribute('data-cookie-baseindex') + MAP_POSTFIX;

				var cookieValue = MAP_Cookie.read( cookieName );
				if( cookieValue == null )
				{
					if( $this.value === '1' )
					{
						if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting 1 to cookieName=' + cookieName );

						MAP_Cookie.set( cookieName, '1', MAP_SYS.map_cookie_expire );
					}
					else
					{
						if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting -1 to cookieName' + cookieName );

						MAP_Cookie.set( cookieName, '-1', MAP_SYS.map_cookie_expire );
					}
				}
				else
				{
					if( cookieValue == "1" )
					{
						if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting checked for cookieName' + cookieName );

						$this.value = '1';
						MAP.mapSyncSlider( $this );
					}
					else
					{
						if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting unchecked for cookieName' + cookieName );

						$this.value = '0';
						MAP.mapSyncSlider( $this );
					}
				}
			});

			//click event
			if( only_init_status == false )
			{
				that.settingsModal.querySelectorAll( '.map-user-preference-checkbox' ).forEach(function( $this ) {
					$this.addEventListener( 'map:toggle', function( e ) {

						if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered map-user-preference-checkbox map:toggle' );

						e.stopImmediatePropagation();

						map_cookie_gesture( 'point', () => {

						if( that.optoutToggled( $this ) ) return;

						that.updateLastConsentRecords();

						var cookieName = 'map_cookie_' + $this.getAttribute('data-cookie-baseindex') + MAP_POSTFIX;

						var currentToggleElm = that.settingsModal.querySelectorAll( '.map-user-preference-checkbox[data-cookie-baseindex="'+$this.getAttribute('data-cookie-baseindex')+'"]' );

						if( $this.value === '1' )
						{
							if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting 1 to cookieName=' + cookieName );

							MAP_Cookie.set( cookieName, '1', MAP_SYS.map_cookie_expire );
							currentToggleElm.forEach( function( elm ) { elm.value = '1'; MAP.mapSyncSlider( elm ); } );

							that.dropInertRefusal();

							that.dispatchConsentEvents( 'myagileprivacy_single_cookie_accept' );
						}
						else
						{
							if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'setting -1 to cookieName' + cookieName );

							MAP_Cookie.set( cookieName, '-1', MAP_SYS.map_cookie_expire );
							currentToggleElm.forEach( function( elm ) { elm.value = '0'; MAP.mapSyncSlider( elm ); } );

							that.dispatchConsentEvents( 'myagileprivacy_single_cookie_reject' );
						}

						MAP_Cookie.set( MAP_ACCEPTED_SOMETHING_COOKIE_NAME, '1', MAP_SYS.map_cookie_expire );
						MAP_Cookie.set( MAP_ACCEPTED_ALL_COOKIE_NAME, '-1', MAP_SYS.map_cookie_expire );

						if( typeof window.CookieShield?.resetAcceptedAllCache === "function" )
						{
							window.CookieShield.resetAcceptedAllCache();
						}

						that.updateSomeConsentGivenStatus();

						var toggledWrapper = $this.closest( '.map_cookie_description_wrapper[data-cookie-api-key]' );
						that.applyConsentWithoutSwitches( 'partial', toggledWrapper ? toggledWrapper.getAttribute( 'data-cookie-api-key' ) : null );

						// after every write of this choice, before the scripts are released
						that.markSignalConsent();
						that.markManualRefusal( false, $this.value === '1', false, ( $this.value === '1' ) ? 'on' : 'off' );

						that.tryToUnblockScripts( true, cookieName );
						} );

					});
				});
			}

			//bof init part ( consent mode)
			that.settingsModal.querySelectorAll( '.map-consent-mode-preference-checkbox' ).forEach( function( elem ) {

				var consent_key = elem.getAttribute( 'data-consent-key' );

				var consentStatus = null;
				let consentVendor = '';


				if( elem.classList.contains( 'map-consent-clarity' ) )
				{
					consentStatus = that.getClarityConsentStatus( consent_key );
					consentVendor = '(Clarity)';
				}

				if( elem.classList.contains( 'map-consent-microsoft' ) )
				{
					consentStatus = that.getMicrosoftConsentStatus( consent_key );
					consentVendor = '(Microsoft)';
				}

				if( elem.classList.contains( 'map-consent-google' ) )
				{
					consentStatus = that.getGoogleConsentStatus( consent_key );
					consentVendor = '(Google)';
				}

				if( consentStatus === 'granted' )
				{
					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + `setting checked for consent_key=${consent_key} ${consentVendor}` );

					elem.value = '1';
					MAP.mapSyncSlider( elem );
				}
				else if( consentStatus === 'denied' )
				{
					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + `setting unchecked for consent_key=${consent_key} ${consentVendor}` );

					elem.value = '0';
					MAP.mapSyncSlider( elem );
				}

			});
			//eof init part ( consent mode)

			if( only_init_status == false ) that.gpc_mark_settled = true;

			// the switches now follow the stored choice
			that.updateOptOutStatus();

			//bof consent mode - click event
			if( only_init_status == false )
			{
				that.settingsModal.querySelectorAll( '.map-consent-mode-preference-checkbox' ).forEach(function( elem ) {
					elem.addEventListener( 'map:toggle', function( e ) {

						if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered map-consent-mode-preference-checkbox map:toggle' );

						e.stopImmediatePropagation();

						map_cookie_gesture( 'point', () => {

						if( that.optoutToggled( elem ) ) return;

						var consent_key = elem.getAttribute( 'data-consent-key' );

						var currentToggleElm = that.settingsModal.querySelectorAll( '.map-consent-mode-preference-checkbox[data-consent-key="' + consent_key + '"]' );

						if( elem.value === '1' )
						{
							that.dropInertRefusal();

							let consentVendor = '';

							if( elem.classList.contains( 'map-consent-clarity' ) )
							{
								consentVendor = '(Clarity)';
								that.updateClarityConsent( consent_key, 'granted', true );
							}

							if( elem.classList.contains( 'map-consent-microsoft' ) )
							{
								consentVendor = '(Microsoft)';
								that.updateMicrosoftConsent( consent_key, 'granted', true );
							}

							if( elem.classList.contains( 'map-consent-google' ) )
							{
								consentVendor = '(Google)';
								that.updateGoogleConsentbyKeyValue( consent_key, 'granted', true );
							}

							if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + `setting granted to consent_key=${consent_key} ${consentVendor}` );

							currentToggleElm.forEach( function( elm ) { elm.value = '1'; MAP.mapSyncSlider( elm ); } );

						}
						else
						{
							let consentVendor = '';

							if( elem.classList.contains( 'map-consent-clarity' ) )
							{
								consentVendor = '(Clarity)';
								that.updateClarityConsent( consent_key, 'denied', true );
							}

							if( elem.classList.contains( 'map-consent-microsoft' ) )
							{
								consentVendor = '(Microsoft)';
								that.updateMicrosoftConsent( consent_key, 'denied', true );
							}

							if( elem.classList.contains( 'map-consent-google' ) )
							{
								consentVendor = '(Google)';
								that.updateGoogleConsentbyKeyValue( consent_key, 'denied', true );
							}

							if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + `setting denied to consent_key=${consent_key} ${consentVendor}` );

							currentToggleElm.forEach( function( elm ) { elm.value = '0'; MAP.mapSyncSlider( elm ); } );
						}

						MAP_Cookie.set( MAP_ACCEPTED_SOMETHING_COOKIE_NAME, '1', MAP_SYS.map_cookie_expire );
						MAP_Cookie.set( MAP_ACCEPTED_ALL_COOKIE_NAME, '-1', MAP_SYS.map_cookie_expire );

						if( typeof window.CookieShield?.resetAcceptedAllCache === "function" )
						{
							window.CookieShield.resetAcceptedAllCache();
						}

						that.updateSomeConsentGivenStatus();
						that.markSignalConsent();
						that.markManualRefusal( false, elem.value === '1', false, ( elem.value === '1' ) ? 'on' : 'off' );

						// the notes above «accept all» follow the Google switches
						if( elem.classList.contains( 'map-consent-google' ) ) that.syncIabConsentModeNotes();

						// set by hand, the signal is the visitor's own choice and no longer the «accept all»'s, also of one still being saved
						if( elem.classList.contains( 'map-consent-google' ) )
						{
							that.releaseIabOptinKey( consent_key );
							( that.iab_cm_touched = that.iab_cm_touched || {} )[ consent_key ] = true;
						}
						} );

					});
				});
			}
			//eof consent mode - click event

			if( only_init_status == false )
			{
				//bof iab part - map:toggle event
				that.settingsModal.addEventListener( 'map:toggle', function( e ) {

					var $this = e.target;

					if( $this.matches( '.map-user-iab-preference-checkbox' ) )
					{
						if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered map-user-iab-preference-checkbox map:toggle' );

						e.stopImmediatePropagation();

						if( that.optoutToggled( $this ) ) return;

						that.updateLastConsentRecords();
						that.markSignalConsent( true );
						that.markManualRefusal( true, $this.value === '1', false, ( $this.value === '1' ) ? 'on' : 'off' );

						var iab_category = $this.getAttribute( 'data-iab-category' );
						var iab_key = $this.getAttribute( 'data-iab-key' );

						// the master switch is all or none
						if( iab_category === 'googleVendorsAcceptAll' )
						{
							$this.classList.remove( 'map-flags' );
						}

						if( $this.value === '1' )
						{
							if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + `setting 1 to iab_category=${iab_category} , iab_key=${iab_key}` );

							that.dropInertRefusal();

							that.dispatchConsentEvents( 'myagileprivacy_iab_item_accept' );

							(async() => {
								while (!MAP_SYS.map_document_load) {
									// MapLogger.log( 'not defined yet' );
									await new Promise(resolve => setTimeout(resolve, 10));
								}

								// after an «accept all» still on its way, so this switch adds to it
								await that.iabAcceptSettled();

								// the switch is a punctual gesture also after the wait
								map_cookie_gesture( 'point', () => {
								if( typeof window.MAPIABTCF_updateConsent === 'function' )
								{
									let updateHtml = false;
									if( iab_category === 'googleVendors' ) updateHtml = true;

									window.MAPIABTCF_doSetUserInteraction();
									window.MAPIABTCF_updateConsent( iab_category, parseInt( iab_key, 10 ),true, true, updateHtml );

									that.updateSomeConsentGivenStatus();
									that.markSignalConsent();
								}
								} );

							})();
						}
						else
						{
							if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + `setting 0 to iab_category=${iab_category} , iab_key=${iab_key}` );

							that.dispatchConsentEvents( 'myagileprivacy_iab_item_reject' );

							(async() => {
								while (!MAP_SYS.map_document_load) {
									// MapLogger.log( 'not defined yet' );
									await new Promise(resolve => setTimeout(resolve, 10));
								}

								// after an «accept all» still on its way, so this switch adds to it
								await that.iabAcceptSettled();

								// the switch is a punctual gesture also after the wait
								map_cookie_gesture( 'point', () => {
								if( typeof window.MAPIABTCF_updateConsent === 'function' )
								{
									let updateHtml = false;
									if( iab_category === 'googleVendors' ) updateHtml = true;

									window.MAPIABTCF_doSetUserInteraction();
									window.MAPIABTCF_updateConsent( iab_category, parseInt( iab_key, 10 ),false, true, updateHtml );

									that.updateSomeConsentGivenStatus();
									that.markSignalConsent();
								}
								} );

							})();
						}

						/**/
					}

				});
				//eof iab part - click event

				//bof iab part - deny all / accept all event
				that.settingsModal.addEventListener( 'click', function( e ) {
					var target = e.target;
					if( target.matches( '.map-privacy-iab-tcf-accept-all-button' ) )
					{
						if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered map-privacy-iab-tcf-accept-all-button click' );

						e.preventDefault();
						e.stopImmediatePropagation();

						map_cookie_gesture( 'point', () => {
						// advertising partners stay locked under the opt-out
						if( map_optout_holds() && !that.isSplitPreview() ) return;

						// under the signal honoured without a mark, accepting all asks a confirmation first
						if( that.iabSignalGuard( null, target, false ) ) return;

						var signalScope = that.iabSignalScope();
						// the complete form confirmed, and still available: the partners turn on as without a refusal
						var full = signalScope && that.ccpa_signal_granting === 'iab-all-full' && that.iabAllFull();
						// a later gesture on the advertising partners takes the place of this one
						var gesture = that.iabGestureNext( true );

						// the Google signals set by hand from here on stay as the visitor leaves them
						that.iab_cm_touched = {};

						that.dropInertRefusal();

						that.updateLastConsentRecords();

						that.dispatchConsentEvents( 'myagileprivacy_iab_accept_all' );

						MAP_Cookie.set( MAP_ACCEPTED_SOMETHING_COOKIE_NAME, '1', MAP_SYS.map_cookie_expire );
						MAP_Cookie.set( MAP_ACCEPTED_ALL_COOKIE_NAME, '-1', MAP_SYS.map_cookie_expire );

						if( typeof window.CookieShield?.resetAcceptedAllCache === "function" )
						{
							window.CookieShield.resetAcceptedAllCache();
						}

						var signalsBefore = JSON.stringify( [ MAP_SYS.current_gconsent, MAP_SYS.current_cconsent, MAP_SYS.current_mconsent ] );

						// without switches in the panel it counts as the banner's «Accept», except under the signal, where only the partners were confirmed
						if( !signalScope ) that.applyConsentWithoutSwitches( 'accept', null, false );

						// the Google advertising signals with their switches, never against the signal honoured nor in the narrower form, and only from a panel that says so; the complete form waits for its save
						var ads = !!( ( !signalScope || full ) && !map_gpc_active() && ( full ? that.settingsModal.querySelector( '#map-ccpa-confirm-full-cmode' ) : that.iabConsentModeNotes()[0] ) );

						if( ads && !full ) that.iabGoogleAds( true );

						var iabInputs = Array.prototype.slice.call( that.settingsModal.querySelectorAll( '.map-user-iab-preference-checkbox' ) );

						// under the signal the Google providers outside the framework stay off, except in the complete form
						if( signalScope && !full ) iabInputs = iabInputs.filter( function( $_this ) { return !that.isIabGoogleSwitch( $_this ); } );

						that.iabSetAcceptAllSkips();

						// precise geolocation kept out stays as it is
						iabInputs = iabInputs.filter( function( $_this ) { return that.iabAcceptAllTouches( $_this ); } );

						// the gesture counts as turning something on only when a partner or a signal really changes
						var turnsOn = iabInputs.some( function( $_this ) { return $_this.value !== '1'; } ) ||
							signalsBefore !== JSON.stringify( [ MAP_SYS.current_gconsent, MAP_SYS.current_cconsent, MAP_SYS.current_mconsent ] );

						iabInputs.forEach(function( $_this ) {
							$_this.classList.remove( 'map-flags' ); // a choice on everything is never partial
							$_this.value = '1';
							MAP.mapSyncSlider( $_this );
						});

						// the complete form writes its marks only once the advertising choice is saved; the choices saved before keep theirs
						if( !full )
						{
							that.markSignalConsent( true );
							that.markManualRefusal( true, turnsOn, false, 'accept' );
						}
						else
						{
							that.markSignalConsent();
						}

						// the narrower form given without the signal is set aside too by a signal honoured later
						var withoutSignal = signalScope && !full && !map_gpc_active();

						(async() => {
							while (!MAP_SYS.map_document_load) {
								// MapLogger.log( 'not defined yet' );
								await new Promise(resolve => setTimeout( resolve, 10 ));
							}

							if( that.iab_gesture !== gesture ) return;

							var accepted = false;

							if( signalScope && !full )
							{
								accepted = that.iabAcceptPartners( iabInputs );

								if( accepted )
								{
									that.updateSomeConsentGivenStatus();

									if( withoutSignal ) that.writeIabOptin( [] );
								}
							}
							else
							{
								// the complete form waits for the vendor list, so the mark below sees the consent
								accepted = await that.iabAcceptAll( full, gesture, 'point' );
							}

							if( !full )
							{
								// the rest of the gesture after the wait, as one punctual write
								map_cookie_gesture( 'point', () => {
								// once saved, everything back on drops the refusal kept only to be applied again
								that.reapplyAfterIabAccept( accepted, gesture );

								that.markSignalConsent();
								} );
							}
							else
							{
								// saved, also by a later attempt of the module, which the switches moved meanwhile wait for too; a gesture made meanwhile decides instead
								var outcome = that.iabAcceptOutcome();

								that.iab_accept_pending = outcome;
								outcome.then( function() { if( that.iab_accept_pending === outcome ) that.iab_accept_pending = null; } );

								var saved = await outcome;
								var superseded = ( that.iab_gesture !== gesture );

								// what opened the complete form still holds: no opt-out request, no signal, still a refusal to lift
								if( superseded || map_optout_holds() || map_gpc_active() || !that.iabSignalScope() ) saved = false;

								// a choice given up leaves nothing waiting in the module, unless a later acceptance put it there
								if( !saved && !( superseded && that.iab_gesture_accept ) && typeof MAP_SYS !== 'undefined' && MAP_SYS && MAP_SYS.iab_pending_consent === 'accept' )
								{
									MAP_SYS.iab_pending_consent = null;
									MAP_SYS.iab_pending_skip_sf = null;
								}

								if( superseded ) return;

								// an opt-in only once saved: the Google signals, the letter and the opt-in mark together, as one punctual write
								map_cookie_gesture( 'point', () => {
								var own = [ 'ad_storage', 'ad_user_data', 'ad_personalization' ].filter( function( k ) { return !that.iab_cm_touched[ k ]; } );
								var adsOn = ( saved && ads && own.length ) ? that.iabGoogleAds( true, own ) : null;

								that.markManualRefusal( true, turnsOn, saved, 'accept' );
								that.reapplyAfterIabAccept( saved, gesture );

								if( saved ) that.writeIabOptin( adsOn ? Object.keys( adsOn ) : [] );

								that.markSignalConsent();
								} );
							}

						})();
						} );
					}
				});

				that.settingsModal.addEventListener( 'click', function( e ) {
					var target = e.target;
					if( target.matches( '.map-privacy-iab-tcf-deny-all-button' ) ) {
						if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered map-privacy-iab-tcf-deny-all-button' );

						e.preventDefault();
						e.stopImmediatePropagation();

						that.iabGestureNext();

						// under the opt-out: every refusal back, no exception left
						if( map_optout_holds() && !that.isSplitPreview() )
						{
							that.optoutRefuseAll( false );
							return;
						}

						map_cookie_gesture( 'point', () => {
						that.updateLastConsentRecords();

						that.dispatchConsentEvents( 'myagileprivacy_iab_reject_all' );

						// the gesture turns something off only when a partner was on or a signal changes
						var partnersOn = Array.prototype.some.call( that.settingsModal.querySelectorAll( '.map-user-iab-preference-checkbox' ), function( $elem ) { return $elem.value === '1'; } );
						var signalsBefore = JSON.stringify( [ MAP_SYS.current_gconsent, MAP_SYS.current_cconsent, MAP_SYS.current_mconsent ] );

						MAP_Cookie.set( MAP_ACCEPTED_SOMETHING_COOKIE_NAME, '1', MAP_SYS.map_cookie_expire );
						MAP_Cookie.set( MAP_ACCEPTED_ALL_COOKIE_NAME, '-1', MAP_SYS.map_cookie_expire );

						if( typeof window.CookieShield?.resetAcceptedAllCache === "function" )
						{
							window.CookieShield.resetAcceptedAllCache();
						}

						// without switches in the panel it counts as the banner's «Reject»
						that.applyConsentWithoutSwitches( 'reject', null, false );

						that.iabGoogleAds( false );

						var turnsOff = partnersOn || signalsBefore !== JSON.stringify( [ MAP_SYS.current_gconsent, MAP_SYS.current_cconsent, MAP_SYS.current_mconsent ] );

						that.settingsModal.querySelectorAll( '.map-user-iab-preference-checkbox' ).forEach( function( $elem ) {
							$elem.classList.remove( 'map-flags' ); // a choice on everything is never partial
							$elem.value = '0';
							MAP.mapSyncSlider( $elem );
						});

						that.markSignalConsent( true );
						that.markManualRefusal( true, false, false, turnsOff ? 'off' : '' );

						// nothing remains of an «accept all»; the choice stays -1/1, which the module does not realign to, so the mark waits for it
						that.dropIabOptinSettled();

						(async() => {
							while (!MAP_SYS.map_document_load) {
								// MapLogger.log( 'not defined yet' );
								await new Promise(resolve => setTimeout(resolve, 10));
							}

							if( typeof window.MAPIABTCF_denyAllConsent === 'function' )
							{
								window.MAPIABTCF_doSetUserInteraction();
								window.MAPIABTCF_denyAllConsent( true );

								that.updateSomeConsentGivenStatus();
							}

							that.markSignalConsent();

						})();
						} );
					}
				});
				//eof iab part - deny all / accept all event
			}

			if( only_init_status == false )
			{
				that.tryToUnblockScripts( false, null );
			}

		}
		catch( error )
		{
			console.error( error );
		}
	},

	notice_i18n: {
		en: { prefix: "[MyAgilePrivacy admin-only notification]", close: "Close",
			detected: "The Cookie Shield has detected the following cookies so far: %s.",
			none: "The Cookie Shield has not detected any cookies.",
			off: "Cookie Shield is turned off. Enable it in order to block cookies.",
			bar_label: "Administrator notices", bar_close_all: "Close all",
			sr_line: "%s, administrator only" },
		it: { prefix: "[MyAgilePrivacy notifica solo per l'amministratore]", close: "Chiudi",
			detected: "Il Cookie Shield ha rilevato finora i seguenti cookie: %s.",
			none: "Il Cookie Shield non ha rilevato alcun cookie.",
			off: "Il Cookie Shield è disattivato. Attivalo per bloccare i cookie.",
			bar_label: "Notifiche per l'amministratore", bar_close_all: "Chiudi tutti",
			sr_line: "%s, solo per l'amministratore" },
		fr: { prefix: "[MyAgilePrivacy notification réservée à l'administrateur]", close: "Fermer",
			detected: "Le Cookie Shield a détecté jusqu'à présent les cookies suivants : %s.",
			none: "Le Cookie Shield n'a détecté aucun cookie.",
			off: "Le Cookie Shield est désactivé. Activez-le pour bloquer les cookies.",
			bar_label: "Notifications pour l'administrateur", bar_close_all: "Tout fermer",
			sr_line: "%s, réservé à l'administrateur" },
		de: { prefix: "[MyAgilePrivacy Hinweis nur für Administratoren]", close: "Schließen",
			detected: "Der Cookie Shield hat bisher die folgenden Cookies erkannt: %s.",
			none: "Der Cookie Shield hat keine Cookies erkannt.",
			off: "Der Cookie Shield ist deaktiviert. Aktivieren Sie ihn, um Cookies zu blockieren.",
			bar_label: "Hinweise für Administratoren", bar_close_all: "Alle schließen",
			sr_line: "%s, nur für Administratoren" },
		es: { prefix: "[MyAgilePrivacy aviso solo para el administrador]", close: "Cerrar",
			detected: "El Cookie Shield ha detectado hasta ahora las siguientes cookies: %s.",
			none: "El Cookie Shield no ha detectado ninguna cookie.",
			off: "El Cookie Shield está desactivado. Actívelo para bloquear las cookies.",
			bar_label: "Avisos para el administrador", bar_close_all: "Cerrar todo",
			sr_line: "%s, solo para el administrador" }
	},

	// Localized admin-notice text with English fallback.
	noticeText: function( key )
	{
		var lang = ( document.documentElement.getAttribute( 'lang' ) || 'en' ).toLowerCase().slice( 0, 2 );
		var table = this.notice_i18n[ lang ] || this.notice_i18n.en;
		return table[ key ] || this.notice_i18n.en[ key ] || '';
	},

	// Slot names are shared with the other plugin, so each product owns its own.
	nb_prefix: 'map',

	// Card layout settings, read on every call because they are printed late.
	nbConfig: function()
	{
		if( typeof window.map_nb_config === 'undefined' ||
			!window.map_nb_config ||
			window.map_nb_config.style !== 'card' )
		{
			return null;
		}

		return window.map_nb_config;
	},

	// A message with a slot name owns its own line, rewritten by later calls with the same slot; without a slot it is appended.
	showNotificationBar: function( message = null, success = null, slot = null )
	{
		try {

			var that = this;
			var host = document.body || document.documentElement;

			if( !host )
			{
				document.addEventListener( 'DOMContentLoaded', function() {
					that.showNotificationBar( message, success, slot );
				}, { once: true } );

				return;
			}

			var config = this.nbConfig();
			var bar    = document.querySelector( '#mapx_notification_bar' );

			if( !bar )
			{
				bar = document.createElement( 'div' );
				bar.setAttribute( 'id','mapx_notification_bar' );

				if( !config )
				{
					bar.innerHTML = "<span class='mapx_close_notification_bar'>" + this.noticeText( 'close' ) + "</span>";
				}

				host.append( bar );
			}

			if( config )
			{
				this.nbPrepareBar( bar );
			}

			this.nbBindClose();

			var key  = slot ? this.nb_prefix + ':' + slot : null;
			var line = key ? bar.querySelector( '[data-map-notice="' + key + '"]' ) : null;

			if( config )
			{
				this.nbWriteCard( bar, line, key, message, success, config );
			}
			else
			{
				this.nbWriteLegacy( bar, line, key, message, success );
			}

			this.nbRefreshCloseAll( bar );

		}
		catch( error )
		{
			console.error( error );
		}
	},

	// Adopts a bar this product may not have created.
	nbPrepareBar: function( bar )
	{
		var that = this;

		if( !bar.classList.contains( 'mapx_nb--card' ) )
		{
			bar.classList.add( 'mapx_nb--card' );
			bar.setAttribute( 'role', 'region' );
			bar.setAttribute( 'aria-label', this.noticeText( 'bar_label' ) );
		}

		// The other plugin can append rows without going through this code.
		if( bar.getAttribute( 'data-mapx-nb-watched' ) !== '1' &&
			typeof MutationObserver !== 'undefined' )
		{
			bar.setAttribute( 'data-mapx-nb-watched', '1' );

			new MutationObserver( function() {
				that.nbRefreshCloseAll( bar );
			} ).observe( bar, { childList: true } );
		}

		var tab = document.querySelector( '#' + this.nbConsentTabId() );

		bar.classList.toggle( 'mapx_nb--has-tab', !!( tab && tab.offsetParent !== null ) );
	},

	nbConsentTabId: function()
	{
		return ( this.settings && this.settings.showagain_div_id ) ? this.settings.showagain_div_id : 'my-agile-privacy-consent-again';
	},

	// One handler per product: the other plugin registers its own.
	nbBindClose: function()
	{
		var root = document.documentElement;
		var attr = 'data-mapx-nb-bound-' + this.nb_prefix;

		if( root.getAttribute( attr ) === '1' )
		{
			return;
		}

		root.setAttribute( attr, '1' );

		var that = this;

		document.addEventListener( 'click', function( event ) {

			var closer = that.nbCloserFrom( event.target );

			if( !closer )
			{
				return;
			}

			event.preventDefault();

			that.nbDismiss( closer );

		}, false );

		document.addEventListener( 'keydown', function( event ) {

			if( event.key !== 'Enter' && event.key !== ' ' && event.key !== 'Spacebar' )
			{
				return;
			}

			var closer = event.target && typeof event.target.closest === 'function'
				? event.target.closest( '.mapx_close_notification_bar' )
				: null;

			if( !closer )
			{
				return;
			}

			event.preventDefault();

			that.nbDismiss( closer );

		}, false );
	},

	nbCloserFrom: function( target )
	{
		if( !target || typeof target.closest !== 'function' )
		{
			return null;
		}

		return target.closest( '.mapx_nb_close, .mapx_nb_close_all, .mapx_close_notification_bar' );
	},

	nbDismiss: function( closer )
	{
		var bar = closer.closest( '#mapx_notification_bar' );

		if( !bar )
		{
			return;
		}

		if( closer.classList.contains( 'mapx_nb_close' ) )
		{
			var line = closer.closest( '.mapx_nb_line' );

			if( !line || !line.parentNode )
			{
				return;
			}

			this.nbMoveFocus( line, bar );
			line.remove();
			this.nbRefreshCloseAll( bar );

			if( !this.nbMessageCount( bar ) )
			{
				this.nbRemoveBar( bar );
			}

			return;
		}

		this.nbMoveFocus( bar, bar );
		this.nbRemoveBar( bar );
	},

	nbRemoveBar: function( bar )
	{
		if( bar.parentNode )
		{
			bar.remove();
		}
	},

	// The two overall close controls are not messages.
	nbMessageCount: function( bar )
	{
		var children = bar.children;
		var count    = 0;

		for( var i = 0; i < children.length; i++ )
		{
			if( children[ i ].classList.contains( 'mapx_nb_close_all' ) ||
				children[ i ].classList.contains( 'mapx_close_notification_bar' ) )
			{
				continue;
			}

			count++;
		}

		return count;
	},

	nbMoveFocus: function( removed, bar )
	{
		var active = document.activeElement;

		if( !active || !removed.contains( active ) )
		{
			return;
		}

		var buttons    = bar.querySelectorAll( '.mapx_nb_close, .mapx_nb_close_all, .mapx_close_notification_bar' );
		var candidates = [];

		for( var i = 0; i < buttons.length; i++ )
		{
			if( !removed.contains( buttons[ i ] ) )
			{
				candidates.push( buttons[ i ] );
			}
		}

		var next = null;

		for( var j = 0; j < candidates.length; j++ )
		{
			next = candidates[ j ];

			if( removed.compareDocumentPosition( candidates[ j ] ) & Node.DOCUMENT_POSITION_FOLLOWING )
			{
				break;
			}
		}

		if( next && typeof next.focus === 'function' )
		{
			next.focus();

			return;
		}

		this.nbFocusBody();
	},

	nbFocusBody: function()
	{
		var body = document.body;

		if( !body || typeof body.focus !== 'function' )
		{
			return;
		}

		body.setAttribute( 'tabindex', '-1' );
		body.focus();

		body.addEventListener( 'blur', function() {
			body.removeAttribute( 'tabindex' );
		}, { once: true } );
	},

	nbWriteCard: function( bar, line, key, message, success, config )
	{
		var text  = String( message || '' );
		var state = success == 1 ? 'success' : ( success == 2 ? 'error' : ( success == 3 ? 'warning' : 'info' ) );
		var stamp = state + '|' + text;

		if( line && line.querySelector( '.mapx_nb_text' ) )
		{
			if( line.getAttribute( 'data-mapx-nb-key' ) === stamp )
			{
				return;
			}
		}
		else
		{
			if( !line )
			{
				line = document.createElement( 'div' );

				if( key )
				{
					line.setAttribute( 'data-map-notice', key );
				}

				bar.append( line );
			}

			line.innerHTML = '';
			this.nbBuildLine( line, config );
		}

		line.className = 'mapx_nb_line mapx_nb_line--' + state;
		line.setAttribute( 'data-mapx-nb-key', stamp );
		line.querySelector( '.mapx_nb_text' ).textContent = text;

		this.nbSetBadge( line, success );
		this.nbAnnounce( config, text );
	},

	nbBuildLine: function( line, config )
	{
		var mascot = document.createElement( 'span' );
		mascot.className = 'mapx_nb_mascot' + ( config.shape === 'round' ? ' mapx_nb_mascot--round' : '' );

		var img = document.createElement( 'img' );
		img.src = String( config.mascot || '' );
		img.alt = '';
		img.setAttribute( 'aria-hidden', 'true' );
		mascot.appendChild( img );

		var card = document.createElement( 'div' );
		card.className = 'mapx_nb_card';

		var sr = document.createElement( 'span' );
		sr.className   = 'mapx_nb_sr';
		sr.textContent = this.nbSrText( config );
		card.appendChild( sr );

		var text = document.createElement( 'span' );
		text.className = 'mapx_nb_text';
		card.appendChild( text );

		var close = document.createElement( 'button' );
		close.type      = 'button';
		close.className = 'mapx_nb_close';
		close.setAttribute( 'aria-label', this.noticeText( 'close' ) );
		close.textContent = '✕';
		card.appendChild( close );

		line.appendChild( mascot );
		line.appendChild( card );
	},

	nbSrText: function( config )
	{
		return this.noticeText( 'sr_line' ).replace( '%s', String( config.product || '' ) );
	},

	nbSetBadge: function( line, success )
	{
		var card = line.querySelector( '.mapx_nb_card' );
		var old  = card.querySelector( '.mapx_nb_badge' );

		if( old )
		{
			old.remove();
		}

		if( success != 1 && success != 2 )
		{
			return;
		}

		var badge = document.createElement( 'span' );
		badge.className   = 'mapx_nb_badge ' + ( success == 1 ? 'mapx_proxification_success_true' : 'mapx_proxification_success_false' );
		badge.textContent = success == 1 ? 'OK!' : 'ERROR!';

		card.insertBefore( badge, card.querySelector( '.mapx_nb_close' ) );
	},

	// The announcing region lives outside the bar, which is removed when empty.
	nbAnnounce: function( config, text )
	{
		var status = document.getElementById( 'mapx_nb_status' );

		if( !status )
		{
			status = document.createElement( 'div' );
			status.setAttribute( 'id', 'mapx_nb_status' );
			status.setAttribute( 'role', 'status' );
			status.className = 'mapx_nb_sr';
			( document.body || document.documentElement ).append( status );
		}

		var spoken = this.nbSrText( config ) + '. ' + text;

		window.setTimeout( function() {

			var node = document.createElement( 'span' );
			node.textContent = spoken;
			status.appendChild( node );

			window.setTimeout( function() {
				if( node.parentNode )
				{
					node.remove();
				}
			}, 6000 );

		}, 60 );
	},

	nbWriteLegacy: function( bar, line, key, message, success )
	{
		var safe_message  = String( message || '' )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' );
		var final_message = '<b>' + this.noticeText( 'prefix' ) + '</b> ' + safe_message;

		if( success == 1 )
		{
			final_message = final_message + '&nbsp;<span class="mapx_proxification_success_true">OK!</span>';
		}

		if( success == 2 )
		{
			final_message = final_message + '&nbsp;<span class="mapx_proxification_success_false">ERROR!</span>';
		}

		if( !line )
		{
			line = document.createElement( 'div' );

			if( key )
			{
				line.setAttribute( 'data-map-notice', key );
			}

			bar.append( line );
		}

		line.innerHTML = final_message;
	},

	// Rows left by the other plugin may have no close button of their own.
	nbRefreshCloseAll: function( bar )
	{
		if( !bar.classList.contains( 'mapx_nb--card' ) )
		{
			return;
		}

		var children = bar.children;
		var orphan   = false;

		for( var i = 0; i < children.length; i++ )
		{
			if( children[ i ].classList.contains( 'mapx_nb_close_all' ) ||
				children[ i ].classList.contains( 'mapx_close_notification_bar' ) )
			{
				continue;
			}

			if( !children[ i ].querySelector( '.mapx_nb_close' ) )
			{
				orphan = true;
				break;
			}
		}

		var legacy = bar.querySelector( ':scope > .mapx_close_notification_bar' );
		var mine   = bar.querySelector( ':scope > .mapx_nb_close_all' );

		if( legacy )
		{
			this.nbPromoteLegacyClose( legacy );
			legacy.hidden = !orphan;

			if( mine )
			{
				mine.remove();
			}

			return;
		}

		if( orphan && !mine )
		{
			mine = document.createElement( 'button' );
			mine.type        = 'button';
			mine.className   = 'mapx_nb_close_all';
			mine.textContent = this.noticeText( 'bar_close_all' );
			bar.append( mine );

			return;
		}

		if( !orphan && mine )
		{
			mine.remove();
		}
	},

	nbPromoteLegacyClose: function( span )
	{
		if( span.getAttribute( 'role' ) === 'button' )
		{
			return;
		}

		span.setAttribute( 'role', 'button' );
		span.setAttribute( 'tabindex', '0' );
		span.setAttribute( 'aria-label', this.noticeText( 'bar_close_all' ) );
	},

	administratorNotices: function()
	{
		try {

			if( typeof MAP.settings !== 'undefined' &&
				MAP.settings.internal_debug
				)
			{
				if( !!MAP?.settings.scan_mode &&
					MAP.settings.scan_mode == 'learning_mode' )
				{
					const this_blocked_friendly_name = [];

					if( map_full_config?.cookie_api_key_remote_id_map_active &&
						typeof map_full_config.cookie_api_key_remote_id_map_active === 'object')
					{
						Object.entries( map_full_config?.cookie_api_key_remote_id_map_active || {} ).
						forEach( ([key, value] ) => {

							const friendlyName = map_full_config?.cookie_api_key_friendly_name_map?.[key];

							if( friendlyName?.desc )
							{
								this_blocked_friendly_name.push( friendlyName?.desc );
							}
						});
					}

					// Include names from the current page load.
					if( typeof CookieShield !== 'undefined' && CookieShield &&
						typeof CookieShield.getDetectedFriendlyNames !== 'undefined' )
					{
						CookieShield.getDetectedFriendlyNames().forEach( function( v ) {
							if( v ) { this_blocked_friendly_name.push( v?.desc ? v.desc : v ); }
						});
					}

					const this_blocked_friendly_name_unique = this_blocked_friendly_name.filter((v, i, a) => a.indexOf(v) === i);

					if( this_blocked_friendly_name_unique.length )
					{
						// Decode HTML entities in names; showNotificationBar escapes the markup again.
						var name_decoder = document.createElement( 'textarea' );
						name_decoder.innerHTML = this_blocked_friendly_name_unique.join( ', ' );

						this.showNotificationBar( this.noticeText( 'detected' ).replace( '%s', name_decoder.value ), null, 'admin' );
					}
					else
					{
						this.showNotificationBar( this.noticeText( 'none' ), null, 'admin' );
					}
				}

				if( !!MAP?.settings.scan_mode &&
					MAP.settings.scan_mode == 'turned_off' )
				{
					this.showNotificationBar( this.noticeText( 'off' ), null, 'admin' );
				}
			}

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//slideUp equivalent function (hide)
	slideUp: function( target, duration=500, callback=null )
	{
		try {

			target.style.transitionProperty = 'height, margin, padding';
			target.style.transitionDuration = duration + 'ms';
			target.style.boxSizing = 'border-box';
			target.style.height = target.scrollHeight + 'px';
			target.offsetHeight;
			target.style.overflow = 'hidden';
			target.style.height = 0;
			target.style.paddingTop = 0;
			target.style.paddingBottom = 0;
			target.style.marginTop = 0;
			target.style.marginBottom = 0;

			window.setTimeout( () => {

				try {

					target.style.display = 'none';
					target.style.removeProperty('height');
					target.style.removeProperty('padding-top');
					target.style.removeProperty('padding-bottom');
					target.style.removeProperty('margin-top');
					target.style.removeProperty('margin-bottom');
					target.style.removeProperty('overflow');
					target.style.removeProperty('transition-duration');
					target.style.removeProperty('transition-property');

				}
				catch( error )
				{
					console.error( error );
				}

			}, duration);

			if( callback )
			{

			}
		}
		catch( error )
		{
			console.error( error );
		}
	 },

	//slideDown equivalent function (show)
	slideDown: function( target, duration=500, callback=null )
	{
		try {

			target.style.removeProperty('display');
			let display = window.getComputedStyle(target).display;

			if( display === 'none' )
			{
				display = 'block';
			}

			target.style.display = display;
			let height = target.scrollHeight;

			target.style.overflow = 'hidden';
			target.style.height = 0;
			target.style.paddingTop = 0;
			target.style.paddingBottom = 0;
			target.style.marginTop = 0;
			target.style.marginBottom = 0;
			target.offsetHeight;
			target.style.boxSizing = 'border-box';
			target.style.transitionProperty = "height, margin, padding";
			target.style.transitionDuration = duration + 'ms';
			target.style.height = height + 'px';
			target.style.removeProperty('padding-top');
			target.style.removeProperty('padding-bottom');
			target.style.removeProperty('margin-top');
			target.style.removeProperty('margin-bottom');

			window.setTimeout( () => {

				try {

					target.style.removeProperty('height');
					target.style.removeProperty('overflow');
					target.style.removeProperty('transition-duration');
					target.style.removeProperty('transition-property');

				}
				catch( error )
				{
					console.error( error );
				}

			}, duration);

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//set overflow height
	setOverflowMaxHeight: function()
	{
		var that = this;

		try {

			var $overflow_container = document.querySelector( '.map-cookielist-overflow-container' );

			if( $overflow_container )
			{
				let $map_tab_container = $overflow_container.parentNode;
				let parentHeight = $map_tab_container.offsetHeight;

				let cookie_list_height = 0;

				Array.from( $overflow_container?.children ).forEach( child => {

					var style = window.getComputedStyle( child );
					var marginTop = parseInt( style.marginTop, 10 );
					var marginBottom = parseInt( style.marginBottom, 10 );
					cookie_list_height += child.offsetHeight + marginTop + marginBottom;

				});

				//add the minimum height of one expanded item
				cookie_list_height += 150;

				let siblingsHeight = 0;

				Array.from( $map_tab_container?.children ).forEach( child => {

					if( child !== $overflow_container )
					{
						var style = window.getComputedStyle( child );
						var marginTop = parseInt( style.marginTop, 10 );
						var marginBottom = parseInt( style.marginBottom, 10 );
						siblingsHeight += child.offsetHeight + marginTop + marginBottom;
					}

				});

				if( parentHeight > cookie_list_height )
				{
					// parent height is too high --> recalculate
					$map_tab_container.style.height = siblingsHeight + cookie_list_height + 'px';
				}
				else
				{
					// need overflow and cookie list height recalculate

					// set calculated max-height to .overflow-cookielist-container
					let maxHeight = parentHeight - siblingsHeight;

					$overflow_container.style.maxHeight = maxHeight + 'px';
				}
			}

		}
		catch( error )
		{
			console.error( error );
		}
	},

	setupAccordion: function()
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function setupAccordion' );

			that.setOverflowMaxHeight();

			that.settingsModal.addEventListener ('click', function( e ) {
				var $this = e.target;
				if( $this.matches( '.map_expandItem' ) )
				{
					var $parent = $this.parentElement;

					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'triggered map_expandItem click' );

					e.preventDefault();
					e.stopImmediatePropagation();

					if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + '.map-tab-header click' );

					var $content = $parent.nextElementSibling;

					if( $parent.classList.contains( 'map-tab-active' ) )
					{
						$parent.classList.remove( 'map-tab-active' );
						that.slideUp( $content, 500 );
					}
					else
					{
						if( !$this.classList.contains( 'map-contextual-expansion' ) )
						{
							document.querySelectorAll( '.map-tab-header' ).forEach( function( $_this ) {

								$_this.classList.remove( 'map-tab-active' );
							});

							document.querySelectorAll( '.map-tab-content' ).forEach( function( $_this ) {
								if( $_this !== $content )
								{
									that.slideUp( $_this, 500 );
								}
							});
						}

						$parent.classList.add( 'map-tab-active' );
						that.slideDown( $content, 500 );
					}
				}
			});

		}
		catch( error )
		{
			console.error( error );
		}
	},

	setupSettingsDialog: function()
	{
		//for preserving scope
		var that = this;

		try {

			var modal = that.settingsModal;

			if( !modal ) return;

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function setupSettingsDialog' );

			// cached markup may carry older attributes: always overwrite
			modal.setAttribute( 'tabindex', '-1' );

			var title = modal.querySelector( '.map-privacy-overview .map-h4-heading' );

			if( title )
			{
				title.setAttribute( 'id', 'map-settings-title' );
				modal.setAttribute( 'aria-labelledby', 'map-settings-title' );
			}

			if( that.bar_elm )
			{
				that.bar_elm.querySelectorAll( '.map-accept-button, .map-reject-button, .map-customize-button' ).forEach( function( $_this ) {
					$_this.removeAttribute( 'aria-pressed' );
				});

				var customize = that.bar_elm.querySelector( '.map-customize-button' );

				if( customize )
				{
					customize.setAttribute( 'aria-haspopup', 'dialog' );
				}
			}

			if( !that.isSettingsPopupOpen() )
			{
				that.markSettingsPopupClosed();
			}

			if( modal.getAttribute( 'data-map-dialog-bound' ) === '1' ) return;

			modal.setAttribute( 'data-map-dialog-bound', '1' );

			modal.addEventListener( 'keydown', function( e ) {

				if( !that.isSettingsPopupOpen() ) return;

				if( e.key === 'Escape' || e.key === 'Esc' )
				{
					// the info overlay handles its own Escape
					if( that.isInfoOverlayShown() ) return;

					e.preventDefault();
					that.closeSettingsPopup( 'escape' );
					return;
				}

				if( e.key !== 'Tab' ) return;

				var ends = that.getFocusEnds( modal );

				if( !ends.first )
				{
					e.preventDefault();
					modal.focus();
					return;
				}

				if( e.shiftKey && ( document.activeElement === ends.first || document.activeElement === modal ) )
				{
					e.preventDefault();
					ends.last.focus();
				}
				else if( !e.shiftKey && document.activeElement === ends.last )
				{
					e.preventDefault();
					ends.first.focus();
				}
			});

			document.addEventListener( 'keydown', function( e ) {

				try {

					if( e.defaultPrevented || !that.isSettingsPopupOpen() ) return;

					var is_tab = ( e.key === 'Tab' );
					var is_escape = ( e.key === 'Escape' || e.key === 'Esc' );

					if( !is_tab && !is_escape ) return;

					var active = document.activeElement;
					var on_body = ( !active || active === document.body || active === document.documentElement );

					if( that.isInfoOverlayShown() )
					{
						if( !is_tab ) return;

						var overlay = document.getElementById( 'map-info-overlay' );

						if( on_body )
						{
							e.preventDefault();
							overlay.focus();
							return;
						}

						if( !overlay.contains( active ) ) return;

						var overlay_ends = that.getFocusEnds( overlay );

						if( e.shiftKey && active === overlay )
						{
							e.preventDefault();
							( overlay_ends.last || overlay ).focus();
						}
						else if( !e.shiftKey && ( !overlay_ends.last || active === overlay_ends.last ) )
						{
							e.preventDefault();
							overlay.focus();
						}

						return;
					}

					if( !on_body ) return;

					e.preventDefault();

					if( is_escape )
					{
						that.closeSettingsPopup( 'escape' );
						return;
					}

					var ends = that.getFocusEnds( modal );
					var target = e.shiftKey ? ends.last : ends.first;

					( target || modal ).focus();
				}
				catch( error )
				{
					console.error( error );
				}
			});

			document.addEventListener( 'focusin', function( e ) {

				try {

					if( !that.isSettingsPopupOpen() ) return;

					var overlay = document.getElementById( 'map-info-overlay' );
					var in_overlay = !!( overlay && overlay.contains( e.target ) );

					if( that.isInfoOverlayShown() )
					{
						if( !in_overlay ) overlay.focus();
						return;
					}

					if( in_overlay || modal.contains( e.target ) ) return;

					var ends = that.getFocusEnds( modal );

					// focus that left backwards lands before the dialog in document order
					var backwards = !!( modal.compareDocumentPosition( e.target ) & Node.DOCUMENT_POSITION_PRECEDING );

					( ( backwards ? ends.last : ends.first ) || modal ).focus();
				}
				catch( error )
				{
					console.error( error );
				}
			});

		}
		catch( error )
		{
			console.error( error );
		}
	},

	isSettingsPopupOpen: function()
	{
		return !!( this.settingsModal && this.settingsModal.classList.contains( 'map-show' ) );
	},

	isInfoOverlayShown: function()
	{
		var overlay = document.getElementById( 'map-info-overlay' );

		return !!( overlay && overlay.style.display === 'block' );
	},

	//first and last keyboard-reachable elements, measured on every call
	getFocusEnds: function( root )
	{
		var ends = { first: null, last: null };

		try {

			var nodes = root.querySelectorAll( 'a[href], area[href], button, input, select, textarea, iframe, [tabindex], [contenteditable="true"]' );

			var reachable = function( el ) {
				return el.tabIndex >= 0 &&
					!el.disabled &&
					el.type !== 'hidden' &&
					el.getClientRects().length > 0 &&
					window.getComputedStyle( el ).visibility !== 'hidden';
			};

			for( var i = 0; i < nodes.length; i++ )
			{
				if( reachable( nodes[ i ] ) )
				{
					ends.first = nodes[ i ];
					break;
				}
			}

			for( var j = nodes.length - 1; j >= 0; j-- )
			{
				if( reachable( nodes[ j ] ) )
				{
					ends.last = nodes[ j ];
					break;
				}
			}
		}
		catch( error )
		{
			console.error( error );
		}

		return ends;
	},

	openSettingsPopup: function( opener )
	{
		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function openSettingsPopup' );

			var modal = this.settingsModal;

			if( !modal ) return false;

			if( !this.isSettingsPopupOpen() )
			{
				this.settings_return = opener || document.activeElement;
			}

			// before any click() or focus() on its content
			modal.removeAttribute( 'inert' );
			modal.setAttribute( 'aria-modal', 'true' );

			modal.classList.add( 'map-show' );
			modal.style.opacity = 0;
			modal.offsetWidth; // Trigger a reflow to ensure the transition starts
			modal.style.transition = 'opacity 1s';
			modal.style.opacity = 1;

			modal.classList.remove( 'map-blowup', 'map-out' );
			modal.classList.add( 'map-blowup' );

			document.body.classList.add( 'map-modal-open' );

			var settings_overlay = document.querySelector( '.map-settings-overlay' );

			if( settings_overlay )
			{
				settings_overlay.classList.add( 'map-show' );
			}

			modal.focus();

			this.mapSyncAllSliders();

			// the consent mode switches may settle after the page load; the advertising module answers once its vendor list is in
			this.updateOptOutStatus();

			return true;
		}
		catch( error )
		{
			console.error( error );
			return false;
		}
	},

	isIabPaneActive: function()
	{
		var modal = this.settingsModal;

		return !!( modal && modal.querySelector( '#map-privacy-iab-tcf-wrapper.map-wrappertab-active' ) );
	},

	showIabPane: function()
	{
		(async() => {

			try {

				while( !MAP_SYS.map_document_load )
				{
					await new Promise( resolve => setTimeout( resolve, 10 ) );
				}

				// full vendor list rendered before the CMP UI is announced
				if( typeof window.MAPIABTCF_ensureFullInit === 'function' )
				{
					window.MAPIABTCF_ensureFullInit().then( function() {
						MAP.mapSyncAllSliders();
						MAP.updateOptOutStatus();

						// only if the IAB pane is still on screen when the load ends
						var iab_on_screen = MAP.isSettingsPopupOpen() &&
							!!document.querySelector( '#map-privacy-iab-tcf-wrapper.map-wrappertab-active' );

						if( iab_on_screen && typeof window.MAPIABTCF_showCMPUI === 'function' )
						{
							window.MAPIABTCF_showCMPUI();
						}
					});
				}
				else if( typeof window.MAPIABTCF_showCMPUI === 'function' )
				{
					window.MAPIABTCF_showCMPUI();
				}
			}
			catch( error )
			{
				console.error( error );
			}

		})();
	},

	markSettingsPopupClosed: function()
	{
		var modal = this.settingsModal;

		if( !modal || this.isSettingsPopupOpen() ) return;

		modal.setAttribute( 'inert', '' );
		modal.removeAttribute( 'aria-modal' );
	},

	closeSettingsPopup: function( why )
	{
		//for preserving scope
		var that = this;

		try {

			if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'internal function closeSettingsPopup' );

			// a confirmation left open is a «No» without effects
			if( this.isOptOutConfirmOpen() && !this.ccpa_withdrawing ) this.closeOptOutConfirm( false );

			if( this.ccpa_due_answer && !this.ccpa_withdrawing )
			{
				this.ccpa_due_answer = false;
				this.touchOptOutMark();
			}

			// under the banner asked again over a kept refusal, closing the panel answers it
			if( this.refusal_bar_due && !this.ccpa_withdrawing )
			{
				this.refusal_bar_due = false;
				this.touchKeptRefusal();
				this.hideBar();
			}

			this.settingsModal.classList.remove( 'map-show' );
			this.settingsModal.classList.add( 'map-out' );
			document.body.classList.remove( 'map-modal-open' );
			document.querySelectorAll( '.map-settings-overlay' ).forEach(function( $_this ) {
				$_this.classList.remove( 'map-show' );
			});

			this.gpcMarkSync();

			var back = this.settings_return;

			this.settings_return = null;

			var visible = function( el ) {
				return !!( el && el.isConnected && typeof el.focus === 'function' && el.getClientRects().length > 0 );
			};

			// focus leaves the dialog before it becomes inert
			if( why === 'escape' )
			{
				var escWidget = this.showagain_elm ? this.showagain_elm.querySelector( '.showConsent' ) : null;
				var target = [ back, this.bar_elm, escWidget ].find( visible );

				if( target )
				{
					target.focus();
				}

				this.markSettingsPopupClosed();

				return;
			}

			// after hideBar() has removed the bar, when the caller hides it
			setTimeout( function() {

				if( that.isSettingsPopupOpen() ) return;

				var widget = that.showagain_elm ? that.showagain_elm.querySelector( '.showConsent' ) : null;
				var target = [ back, widget, that.bar_elm ].find( visible );

				if( target )
				{
					target.focus();
				}
				else if( that.settingsModal.contains( document.activeElement ) )
				{
					document.activeElement.blur();
				}

				that.markSettingsPopupClosed();

			}, 200 );

			(async() => {

				while( !MAP_SYS.map_document_load )
				{
					//MapLogger.log( 'not defined yet' );
					await new Promise( resolve => setTimeout( resolve, 10 ) );
				}

				await MAP.iabAcceptSettled();

				if( typeof window.MAPIABTCF_hideCMPUI === 'function' )
				{
					window.MAPIABTCF_hideCMPUI();
				}

			})();

		}
		catch( error )
		{
			console.error( error );
		}
	},

	checkJsShield: function()
	{
		try {

			if( !( typeof map_ajax !== 'undefined' && map_ajax?.ajax_url && MAP?.settings ) )
			{
				MapLogger.error( MAP_SYS.maplog + 'Error: missing map_ajax variable running checkJsShield function' );
				return;
			}

			if( typeof CookieShield === 'undefined' ||
				(
					typeof cookie_api_key_remote_id_map_active === 'undefined' ||
					typeof map_full_config?.cookie_api_key_remote_id_map_active === 'undefined' )
			)
			{
				var data = {
					action: 'map_missing_cookie_shield',
					detected: 0,
				};

				MAP_SYS.map_missing_cookie_shield = 1;
			}
			else
			{
				var data = {
					action: 'map_missing_cookie_shield',
					detected: 1,
				};

				MAP_SYS.map_missing_cookie_shield = 0;
			}

			data['map_api_token'] = map_ajax?.api_token || '';

			fetch( map_ajax.ajax_url, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded'
				},
				body: new URLSearchParams( data )
			})
			.then( response => response.text() )
			.then( responseText => {
				MapLogger.debug( MAP_SYS.maplog, responseText );
			})
			.catch( error => console.error( 'Error sending data running checkJsShield function:', error ) );

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//f. for checking Google Consent Mode
	checkConsentModeStatus: function()
	{
		try {

			if( !( typeof map_ajax !== 'undefined' && map_ajax?.ajax_url && MAP?.settings ) )
			{
				console.error( MAP_SYS.maplog + 'Error: missing map_ajax variable running checkConsentModeStatus function' );
				return;
			}

			const googleTagRegex = /^(G-|UA-|AW-)/;
			let is_consent_valid = false;
			let has_valid_google_tag = false;
			let error_motivation = '';
			let error_code = null;

			// Check if Consent Mode is enabled
			if( !MAP_SYS?.cmode_v2 )
			{
				error_motivation = 'Consent Mode V2 not enabled';
				error_code = 10;
			}
			// Check if dataLayer is defined and not null
			else if( typeof dataLayer === 'undefined' || dataLayer === null )
			{
				error_motivation = 'missing dataLayer';
				error_code = 20;
			}
			else
			{
				for( let i = 0; i < dataLayer.length; i++ )
				{
					const item = dataLayer[i];

					if( item && ( Array.isArray( item ) || typeof item === 'object' ) )
					{
						const firstArg = item[0];
						const secondArg = item[1];

						// Check for consent set
						if( firstArg === 'consent' && secondArg === 'default' )
						{
							is_consent_valid = true;
						}

						// Check for Google Tag config
						if( firstArg === 'config' && googleTagRegex.test( secondArg ) )
						{
							has_valid_google_tag = true;
						}

						// Validate that Google Tag configs aren't set before consent
						if( !is_consent_valid )
						{
							if( ( firstArg === 'config' && googleTagRegex.test( secondArg ) ) || firstArg === 'event' )
							{
								error_motivation = `Consent is set after Google tag ${secondArg} `;
								error_code = 30;
								break;
							}
						}
					}
				}

				// Check if consent was never set
				if( !is_consent_valid && error_code === null && MAP_SYS?.cmode_v2_implementation_type != 'gtm' )
				{
					error_motivation = 'No consent set before Google tags';
					error_code = 40;
				}

				// Check if no Google Tag was validated
				if( !has_valid_google_tag && MAP_SYS?.cmode_v2_implementation_type != 'gtm' )
				{
					error_motivation = 'A valid Google Tag seems missing';
					error_code = 50;
				}
			}

			const result = {
				isValid: ( error_code === null ) ? true : false,
				reason: error_motivation,
				code: error_code
			};

			if( result.isValid )
			{
				let the_message = 'The Consent Mode V2 is set up correctly.';

				MapLogger.log( MAP_SYS.maplog + the_message );

				//this.showNotificationBar( the_message, 1 );
			}
			else
			{
				let the_message = 'The sending of consent is not set up correctly - ' + result.reason + '.';

				MapLogger.log( MAP_SYS.maplog + the_message );

				//this.showNotificationBar( the_message, 2 );
			}

			// Prepare data to be sent to the server
			const data = {
				action: 'map_check_consent_mode_status',
				map_api_token: map_ajax?.api_token || '',
				is_consent_valid: ( result.isValid ) ? 1 : 0,
				error_motivation: result.reason,
				error_code: result.code
			};

			// Logic for sending data based on the conditions
			if( ( MAP_SYS.cmode_v2_js_on_error === true && result.isValid ) ||
				( MAP_SYS.cmode_v2_js_on_error === false && !result.isValid )
			)
			{
				fetch( map_ajax.ajax_url, {
						method: 'POST',
						headers: {
							'Content-Type': 'application/x-www-form-urlencoded'
						},
						body: new URLSearchParams(data)
					})
					.then(response => response.text())
					.then(responseText => {
						MapLogger.debug( MAP_SYS.maplog, responseText );
					})
					.catch( error => console.error( 'Error sending data running checkConsentModeStatus function:', error ) );
			}

		}
		catch( error )
		{
			console.error( error );
		}
	},

	sendDetectedKeys: function()
	{
		try {

			if( !( typeof map_ajax !== 'undefined' && map_ajax?.ajax_url && MAP?.settings ) )
			{
				console.error( MAP_SYS.maplog + 'Error: missing map_ajax variable running sendDetectedKeys function' );
				return;
			}

			if( typeof CookieShield !== 'undefined' &&
				CookieShield )
			{
				var detectableKeys = CookieShield.getDetectableKeys();
				var detectedKeys = CookieShield.getDetectedKeys();

				MAP_SYS.map_detectableKeys = detectableKeys;
				MAP_SYS.map_detectedKeys = detectedKeys;

				if( map_ajax )
				{
					var detectableKeys_to_send = null;

					if( detectableKeys && detectableKeys.length > 0 )
					{
						detectableKeys_to_send = detectableKeys.join( ',' );
					}

					var detectedKeys_to_send = null;

					if( detectedKeys && detectedKeys.length > 0 )
					{
						detectedKeys_to_send = detectedKeys.join( ',' );
					}

					var data = {
						action: 'map_save_detected_keys',
						map_api_token: map_ajax?.api_token || '',
						detectableKeys: detectableKeys_to_send,
						detectedKeys: detectedKeys_to_send
					};

					fetch(map_ajax.ajax_url, {
						method: 'POST',
						headers: {
							'Content-Type': 'application/x-www-form-urlencoded'
						},
						body: new URLSearchParams( data )
					})
					.then( response => response.text() )
					.then( responseText => {
						MapLogger.groupCollapsed( MAP_SYS.maplog + 'sendDetectedKeys detectableKeys=' + detectableKeys_to_send + ' , detectedKeys=' + detectedKeys_to_send + ' with response :' );
						MapLogger.debug( MAP_SYS.maplog, responseText );
						MapLogger.groupEnd();
					});
				}
			}

		}
		catch( error )
		{
			console.error( error );
		}
	},

	sendDiagnosticData: function( is_probe )
	{
	    var is_probe = !!is_probe;

	    try
	    {
	        if( !( typeof map_ajax !== 'undefined' && map_ajax?.api_url && map_ajax?.api_token && MAP?.settings ) )
	        {
	            console.error( MAP_SYS.maplog + 'Error: missing map_ajax variable running sendDiagnosticData function' );
	            return Promise.reject( 'missing map_ajax' );
	        }

	        // --- 1. Keys ---
	        var detectableKeys_to_send = null;
	        var detectedKeys_to_send   = null;
	        var send_detected_keys     = 0;

	        if(
	            MAP.settings &&
	            (
	                ( MAP.settings.scan_mode && MAP.settings.scan_mode == 'learning_mode' ) ||
	                ( map_ajax.force_js_learning_mode == 1 )
	            )
	        )
	        {
	            send_detected_keys = 1;

	            if( typeof CookieShield !== 'undefined' && CookieShield )
	            {
	                var detectableKeys = CookieShield.getDetectableKeys();
	                var detectedKeys   = CookieShield.getDetectedKeys();

	                MAP_SYS.map_detectableKeys = detectableKeys;
	                MAP_SYS.map_detectedKeys   = detectedKeys;

	                if( detectableKeys && detectableKeys.length > 0 )
	                    detectableKeys_to_send = detectableKeys.join(',');

	                if( detectedKeys && detectedKeys.length > 0 )
	                    detectedKeys_to_send = detectedKeys.join(',');
	            }
	        }

	        // --- 2. JS SHIELD ---
	        var cookie_shield_detected = 0;

	        if(
	            typeof CookieShield !== 'undefined' &&
	            CookieShield &&
	            typeof map_full_config?.cookie_api_key_remote_id_map_active !== 'undefined'
	        )
	        {
	            cookie_shield_detected            = 1;
	            MAP_SYS.map_missing_cookie_shield = 0;
	        }
	        else
	        {
	            MAP_SYS.map_missing_cookie_shield = 1;
	        }

	        // --- 3. CONSENT MODE ---
	        const googleTagRegex = /^(G-|UA-|AW-)/;
	        var is_consent_valid     = false;
	        var has_valid_google_tag = false;
	        var error_motivation     = '';
	        var error_code           = null;

	        if( !MAP_SYS?.cmode_v2 )
	        {
	            error_motivation = 'Consent Mode V2 not enabled';
	            error_code = 10;
	        }
	        else if( typeof dataLayer === 'undefined' || dataLayer === null )
	        {
	            error_motivation = 'missing dataLayer';
	            error_code = 20;
	        }
	        else
	        {
	            for( var i = 0; i < dataLayer.length; i++ )
	            {
	                var item = dataLayer[i];

	                if( item && ( Array.isArray( item ) || typeof item === 'object' ) )
	                {
	                    var firstArg  = item[0];
	                    var secondArg = item[1];

	                    if( firstArg === 'consent' && secondArg === 'default' )
	                        is_consent_valid = true;

	                    if( firstArg === 'config' && googleTagRegex.test( secondArg ) )
	                        has_valid_google_tag = true;

	                    if( !is_consent_valid )
	                    {
	                        if( ( firstArg === 'config' && googleTagRegex.test( secondArg ) ) || firstArg === 'event' )
	                        {
	                            error_motivation = 'Consent is set after Google tag ' + secondArg;
	                            error_code = 30;
	                            break;
	                        }
	                    }
	                }
	            }

	            if( !is_consent_valid && error_code === null && MAP_SYS?.cmode_v2_implementation_type != 'gtm' )
	            {
	                error_motivation = 'No consent set before Google tags';
	                error_code = 40;
	            }

	            if( !has_valid_google_tag && MAP_SYS?.cmode_v2_implementation_type != 'gtm' )
	            {
	                error_motivation = 'A valid Google Tag seems missing';
	                error_code = 50;
	            }
	        }

	        var consent_is_valid_int = ( error_code === null ) ? 1 : 0;

	        if( consent_is_valid_int )
	            MapLogger.log( MAP_SYS.maplog + 'The Consent Mode V2 is set up correctly.' );
	        else
	            MapLogger.log( MAP_SYS.maplog + 'The sending of consent is not set up correctly - ' + error_motivation + '.' );

	        // --- 4. PAYLOAD ---
	        var data = {
	            action             		: 'map_diagnostic_data',
	            map_api_token      		: map_ajax.api_token,
	            send_detected_keys 		: send_detected_keys,
	            detectableKeys     		: detectableKeys_to_send,
	            detectedKeys       		: detectedKeys_to_send,
	            cookie_shield_detected 	: cookie_shield_detected,
	            is_consent_valid   		: consent_is_valid_int,
	            error_motivation   		: error_motivation,
	            error_code         		: error_code !== null ? error_code : ''
	        };

	        return fetch( map_ajax.api_url, {
	            method: 'POST',
	            headers: {
	                'Content-Type': 'application/x-www-form-urlencoded'
	            },
	            body: new URLSearchParams( data )
	        })
	        .then( response => {
	            if( !response.ok )
	            {
	                throw new Error( 'HTTP error ' + response.status );
	            }
	            return response.text();
	        })
	        .then( responseText => {
	            MapLogger.groupCollapsed( MAP_SYS.maplog + 'sendDiagnosticData response:' );
	            MapLogger.debug( MAP_SYS.maplog, responseText );
	            MapLogger.groupEnd();
	        });

	    }
	    catch( error )
	    {
	        console.error( error );
	        return Promise.reject( error );
	    }
	},

	//inspect cookie script configuration
	debugCookieScripts: function()
	{
		try {

			var list = [];

			var $scripts = document.querySelectorAll( 'script.my_agile_privacy_activate._js_noscript_type_mode, textarea.my_agile_privacy_activate._raw_type_mode');

			$scripts.forEach(function($this) {

				var cookie_name = $this.getAttribute( 'data-cookie-name' );
				var cookie_api_key = $this.getAttribute( 'data-cookie-api-key' );

				var code = null;
				var mode = null;

				if( $this.classList.contains( '_js_noscript_type_mode' ) ) {
					mode = 'js_noscript';
					code = $this.innerHTML;
				}

				if( $this.classList.contains( '_raw_type_mode' ) ) {
					mode = 'raw';
					code = $this.firstChild.nodeValue;
				}

				var object = {
					'cookie_name': cookie_name,
					'cookie_api_key': cookie_api_key,
					'mode': mode,
					'code': code
				};

				list.push( object );

			});

			return list;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//get list of available cookies
	getAvailableCookieList: function()
	{
		try {

			var list = [];

			var $my_agile_privacy_activated = document.querySelectorAll( '.map_cookie_description_wrapper' );

			$my_agile_privacy_activated.forEach( function( $this ) {

				var cookie_name = $this.getAttribute( 'data-cookie-name' );
				var cookie_api_key = $this.getAttribute( 'data-cookie-api-key' );

				if( cookie_api_key )
				{
					list.push( cookie_api_key );
				}
				else
				{
					list.push( cookie_name );
				}

			});

			return list;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//get list of activated cookies
	getActivatedCookiesList: function()
	{
		try {

			var list = [];

			var $my_agile_privacy_activated = document.querySelectorAll( '.map_cookie_description_wrapper._is_activated' );

			$my_agile_privacy_activated.forEach(function( $this ) {

				var cookie_name = $this.getAttribute( 'data-cookie-name' );
				var cookie_api_key = $this.getAttribute( 'data-cookie-api-key' );

				if( cookie_api_key )
				{
					list.push( cookie_api_key );
				}
				else
				{
					list.push( cookie_name );
				}

			});

			return list;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	//get list of disactivated cookies
	getDisactivatedCookiesList: function()
	{
		try {

			var list = [];

			var $my_agile_privacy_activated = document.querySelectorAll( '.map_cookie_description_wrapper:not(._is_activated)' );

			$my_agile_privacy_activated.forEach( function( $this ) {

				var cookie_name = $this.getAttribute( 'data-cookie-name' );
				var cookie_api_key = $this.getAttribute( 'data-cookie-api-key' );

				if( cookie_api_key )
				{
					list.push( cookie_api_key );
				}
				else
				{
					list.push( cookie_name );
				}

			});

			return list;

		}
		catch( error )
		{
			console.error( error );
		}
	},

	// Sync .map-slider-on CSS class with hidden input value
	mapSyncSlider: function( input )
	{
		if( !input ) return;
		var slider = input.nextElementSibling;
		if( slider && slider.classList.contains( 'map-slider' ) )
		{
			if( input.value === '1' )
			{
				slider.classList.add( 'map-slider-on' );
			}
			else
			{
				slider.classList.remove( 'map-slider-on' );
			}

			MAP.mapSyncAria( input, slider );

			// the IAB bundle changes map-flags right after this call
			Promise.resolve().then( function() { MAP.mapSyncAria( input, slider ); } );

			// the bundle rewrites its switches: the lock under the opt-out goes back on each of them
			if( input.classList.contains( 'map-user-iab-preference-checkbox' ) ) MAP.syncIabOptOutLock( slider );
		}
	},

	// aria-checked from the hidden input value
	mapSyncAria: function( input, slider )
	{
		try {

			var state = 'false';

			if( input.value === '1' )
			{
				state = input.classList.contains( 'map-flags' ) ? 'mixed' : 'true';
			}

			if( slider.getAttribute( 'aria-checked' ) !== state )
			{
				slider.setAttribute( 'aria-checked', state );
			}
		}
		catch( error )
		{
			console.error( error );
		}
	},

	// aria-checked of every switch in the settings popup
	mapSyncAllSliders: function()
	{
		try {

			var modal = this.settingsModal;

			if( !modal ) return;

			modal.querySelectorAll( '.map-slider[role="checkbox"]' ).forEach( function( slider ) {

				var input = slider.previousElementSibling;

				if( !input || input.tagName !== 'INPUT' )
				{
					var mapForClass = [...slider.classList].find( cls => cls.startsWith( 'map-for-' ) );
					input = mapForClass ? document.getElementById( mapForClass.replace( 'map-for-', '' ) ) : null;
				}

				if( input )
				{
					MAP.mapSyncAria( input, slider );
				}
			});

			// switches added after the first render
			this.updateSignalConflict();
			this.syncIabOptOutLock();
		}
		catch( error )
		{
			console.error( error );
		}
	},

	// entry point called after geo config is copied into MAP_SYS

	/**
	 * Geo init: reads the geo cookie or resolves it, then applies the regime.
	 */
	mapGeoInit: function()
	{
		var that = this;

		try
		{
			MapLogger.log( 'MAP-GEO', 'mapGeoInit: start' );

			if( ! MAP_SYS.geo_enabled ) { MapLogger.log( 'MAP-GEO', 'mapGeoInit: geo_enabled=false → abort' ); return; }

			// optional geo re-resolution path.
			var testParam = that.mapGeoTestParam();
			if( testParam )
			{
				MapLogger.log( 'MAP-GEO', 'mapGeoInit: test override = ' + testParam + ' → bypass cookie, force resolve' );
				that.mapGeoResolve();
				return;
			}

			var cookieVal = MAP_Cookie.read( 'map_geo' );

			if( cookieVal )
			{
				var parsed = null;
				try { parsed = JSON.parse( cookieVal ); } catch(e) {}

				// a US cookie written before the state is asked again once per tab, where the page has state sections
				if( parsed && parsed.country === 'us' && parsed.native && typeof parsed.region !== 'string' &&
					map_gpp_us_map() && !map_geo_retry_given_up() )
				{
					MapLogger.log( 'MAP-GEO', 'mapGeoInit: US cookie without the state → resolve, the cookie kept on failure', parsed );
					that.geo_keep = { country: parsed.country, native: parsed.native };
					that.mapGeoResolve();
					return;
				}

				if( parsed && parsed.country && parsed.native )
				{
					MAP_SYS.geo_country  = parsed.country;
					MAP_SYS.geo_native   = parsed.native;
					MAP_SYS.geo_resolved = true;
					MapLogger.log( 'MAP-GEO', 'mapGeoInit: cookie present → use it', parsed );
					that.mapGeoApply();
					return;
				}
				MapLogger.log( 'MAP-GEO', 'mapGeoInit: cookie present but invalid → resolve via endpoint', cookieVal );
			}
			else
			{
				MapLogger.log( 'MAP-GEO', 'mapGeoInit: no cookie → resolve via endpoint' );
			}

			// No valid cookie: resolve.
			that.mapGeoResolve();
		}
		catch( error ) { MapLogger.log( 'MAP-GEO', 'mapGeoInit: ERROR', error ); console.error( error ); }
	},

	/**
	 * Returns the optional country override query parameter (uppercased, optionally with a state: US-TX), or '' when absent.
	 */
	mapGeoTestParam: function()
	{
		try {
			var m = window.location.search.match( /[?&]map_geo_test=([a-zA-Z]{2}(?:-[a-zA-Z]{2})?)\b/ );
			return m ? m[1].toUpperCase() : '';
		} catch( e ) { return ''; }
	},

	/**
	 * Applies the default regime and finalizes the banner.
	 */
	mapGeoFailClosed: function()
	{
		// a US cookie written before the state stays as it was, and this tab does not ask again
		if( this.geo_keep )
		{
			var keep = this.geo_keep;

			this.geo_keep = null;

			try {
				window.sessionStorage.setItem( 'map_geo_retry', '1' );
			}
			catch( e )
			{
				MapLogger.debug( e );
			}

			MAP_SYS.geo_country  = keep.country;
			MAP_SYS.geo_native   = keep.native;
			MAP_SYS.geo_resolved = true;
			MapLogger.log( 'MAP-GEO', 'mapGeoFailClosed: state request failed → cookie kept as it was', keep );

			this.mapGeoApply();
			return;
		}

		MAP_SYS.geo_country  = 'unknown';
		MAP_SYS.geo_native   = 'block';
		MAP_SYS.geo_eff_type = 'block';
		MAP_SYS.geo_resolved = true;
		MapLogger.log( 'MAP-GEO', 'mapGeoFailClosed: geo resolution failed → block (opt-in)' );

		this.settleSignalHold();

		this.mapGeoWithdrawImplicit();

		if( MAP_SYS.geo_bar_deferred )
		{
			MAP_SYS.geo_bar_deferred = false;
			MapLogger.log( 'MAP-GEO', 'mapGeoFailClosed: finalizing deferred banner (toggleBar → block)' );
			this.toggleBar();
		}

		// the country counts as known: the notes on sensitive data and precise geolocation follow it
		this.iabSetAcceptAllSkips();
		this.syncUsSensitiveNote();
		this.syncIabOptOutLock();
	},

	mapGeoResolve: function()
	{
		var that = this;

		if( ! ( typeof map_ajax !== 'undefined' && map_ajax && map_ajax.advanced_api_url && map_ajax.api_token ) )
		{
			MapLogger.log( 'MAP-GEO', 'mapGeoResolve: missing map_ajax config (advanced_api_url/api_token) → fail-closed (block)' );
			that.mapGeoFailClosed();
			return;
		}

		var test     = that.mapGeoTestParam();
		var testQs   = test ? ( 'map_geo_test=' + encodeURIComponent( test ) ) : '';
		var apiUrl   = test ? ( map_ajax.advanced_api_url + ( map_ajax.advanced_api_url.indexOf('?') === -1 ? '?' : '&' ) + testQs ) : map_ajax.advanced_api_url;

		var budgetMs = 3000;
		var apiMs    = 1500;

		// one outcome per page; a valid answer that arrives later is kept for the next page
		var settled    = false;
		var applied    = false;
		var late       = null;
		var lateSource = '';
		var guard      = null;
		var keeping    = !! that.geo_keep;

		var finish = function( fn )
		{
			if( settled ) { return; }
			settled = true;
			clearTimeout( guard );
			fn();
		};

		var failClosed = function()
		{
			finish( function() { that.mapGeoFailClosed(); } );
		};

		var keepLate = function( data, source )
		{
			if( ! ( data && data.country && data.native ) ) { MapLogger.log( 'MAP-GEO', 'mapGeoResolve: late ' + source + ' answer invalid → ignored', data ); return; }

			// a cookie being kept is never replaced by a failure or by an answer without the state
			if( keeping && ( data.country === 'unknown' || typeof data.region !== 'string' ) ) { MapLogger.log( 'MAP-GEO', 'mapGeoResolve: late ' + source + ' answer without the state → cookie kept', data ); return; }

			if( lateSource === 'wp-ajax' && source !== 'wp-ajax' ) { MapLogger.log( 'MAP-GEO', 'mapGeoResolve: late ' + source + ' answer ignored, wp-ajax answer already kept', data ); return; }

			MapLogger.log( 'MAP-GEO', 'mapGeoResolve: late ' + source + ' answer kept for the next page, not applied', data );

			if( late === null )
			{
				window.addEventListener( 'pagehide', function()
				{
					if( applied || ! late ) { return; }
					try { MAP_Cookie.set( 'map_geo', JSON.stringify( that.mapGeoCookieValue( late ) ), 7 ); }
					catch( e ) { MapLogger.debug( e ); }
				} );
			}

			late       = data;
			lateSource = source;
		};

		var settle = function( data, source )
		{
			if( settled ) { keepLate( data, source ); return; }
			applied = !! ( data && data.country && data.native );
			finish( function() { that.mapGeoHandleResult( data ); } );
		};

		guard = setTimeout( function()
		{
			if( settled ) { return; }
			MapLogger.log( 'MAP-GEO', 'mapGeoResolve: timeout after ' + budgetMs + ' ms → fail-closed (block)' );
			failClosed();
		}, budgetMs );

		var viaAjax = function()
		{
			if( ! map_ajax.ajax_url ) { MapLogger.log( 'MAP-GEO', 'mapGeoResolve: no ajax_url → fail-closed (block)' ); failClosed(); return; }

			var ajaxUrl = test ? ( map_ajax.ajax_url + ( map_ajax.ajax_url.indexOf('?') === -1 ? '?' : '&' ) + testQs ) : map_ajax.ajax_url;

			MapLogger.log( 'MAP-GEO', 'mapGeoResolve: calling wp-ajax', { url: ajaxUrl, test: test || '(none)' } );

			fetch( ajaxUrl, {
				method  : 'POST',
				headers : { 'Content-Type': 'application/x-www-form-urlencoded' },
				body    : new URLSearchParams( {
					action        : 'map_advanced_resolve_geo',
					map_api_token : map_ajax.api_token
				} )
			} )
			.then( function( resp ) { return resp.json(); } )
			.then( function( data ) { MapLogger.log( 'MAP-GEO', 'mapGeoResolve: wp-ajax OK', data ); settle( data, 'wp-ajax' ); } )
			.catch( function( err2 ) { MapLogger.log( 'MAP-GEO', 'mapGeoResolve: wp-ajax failed → fail-closed (block)', String( err2 ) ); failClosed(); } );
		};

		// an earlier failure on this browser
		if( MAP_Cookie.read( MAP_GEO_TRANSPORT_COOKIE_NAME ) )
		{
			MapLogger.log( 'MAP-GEO', 'mapGeoResolve: fast endpoint marked as failing → wp-ajax' );
			viaAjax();
			return;
		}

		MapLogger.log( 'MAP-GEO', 'mapGeoResolve: calling advanced-api.php', { url: apiUrl, test: test || '(none)' } );

		var apiOver    = false;
		var apiTimer   = null;
		var controller = ( typeof AbortController !== 'undefined' ) ? new AbortController() : null;

		var apiFailed = function( why )
		{
			if( apiOver ) { return; }
			apiOver = true;
			clearTimeout( apiTimer );

			MapLogger.log( 'MAP-GEO', 'mapGeoResolve: advanced-api.php failed → fallback wp-ajax', why );

			MAP_Cookie.set( MAP_GEO_TRANSPORT_COOKIE_NAME, '1', 7 );

			viaAjax();
		};

		apiTimer = setTimeout( function()
		{
			apiFailed( 'timeout after ' + apiMs + ' ms' );
			if( controller ) { try { controller.abort(); } catch( e ) { MapLogger.debug( e ); } }
		}, apiMs );

		var apiOptions = {
			method  : 'POST',
			headers : { 'Content-Type': 'application/x-www-form-urlencoded' },
			body    : new URLSearchParams( {
				action        : 'map_resolve_geo',
				map_api_token : map_ajax.api_token
			} )
		};

		if( controller ) { apiOptions.signal = controller.signal; }

		fetch( apiUrl, apiOptions )
		.then( function( resp ) {
			if( ! resp.ok ) { throw new Error( 'advanced-api.php ' + resp.status ); }
			return resp.json();
		} )
		.then( function( data ) {
			if( apiOver ) { keepLate( data, 'advanced-api.php' ); return; }
			apiOver = true;
			clearTimeout( apiTimer );
			MapLogger.log( 'MAP-GEO', 'mapGeoResolve: advanced-api.php OK', data );
			settle( data, 'advanced-api.php' );
		} )
		.catch( function( err ) { apiFailed( String( err ) ); } );
	},

	/**
	 * Processes the endpoint response, writes the cookie, and applies the regime.
	 *
	 * @param {Object} data  { country: string, native: 'block'|'noblock' }
	 */
	mapGeoHandleResult: function( data )
	{
		try
		{
			if( ! data || ! data.country || ! data.native )
			{
				MapLogger.log( 'MAP-GEO', 'mapGeoHandleResult: invalid result → fail-closed (block, no cookie)', data );
				this.mapGeoFailClosed();
				return;
			}

			// the server's own failure answer counts as a failure while a cookie is being kept
			if( this.geo_keep && data.country === 'unknown' )
			{
				MapLogger.log( 'MAP-GEO', 'mapGeoHandleResult: failure answer while keeping the cookie → kept as it was', data );
				this.mapGeoFailClosed();
				return;
			}

			this.geo_keep = null;

			MAP_SYS.geo_country  = data.country;
			MAP_SYS.geo_native   = data.native;
			MAP_SYS.geo_resolved = true;

			// Write the geo cookie.
			var geoValue = this.mapGeoCookieValue( data );
			MAP_Cookie.set( 'map_geo', JSON.stringify( geoValue ), 7 );
			MapLogger.log( 'MAP-GEO', 'mapGeoHandleResult: cookie map_geo written', geoValue );

			this.mapGeoApply();
		}
		catch( error ) { MapLogger.log( 'MAP-GEO', 'mapGeoHandleResult: ERROR', error ); console.error( error ); }
	},

	/**
	 * The value stored in map_geo: the state only when the answer carries it as a string, an empty one included.
	 *
	 * @param {Object} data  { country, native, region? }
	 */
	mapGeoCookieValue: function( data )
	{
		var value = { country: data.country, native: data.native };

		if( typeof data.region === 'string' )
		{
			value.region = /^[a-z]{2}$/.test( data.region ) ? data.region : '';
		}

		return value;
	},

	/**
	 * Computes effType and, when no-block, sets implicit consent + unblocks scripts.
	 */
	mapGeoApply: function()
	{
		try
		{
			if( ! MAP_SYS.geo_resolved ) { MapLogger.log( 'MAP-GEO', 'mapGeoApply: not resolved yet → abort' ); return; }

			if( this.isSplitPreview() ) { MapLogger.log( 'MAP-GEO', 'mapGeoApply: preview → abort' ); return; }

			MAP_SYS.geo_eff_type = this.mapGeoEffType( MAP_SYS.geo_country, MAP_SYS.geo_native );

			MapLogger.log( 'MAP-GEO', 'mapGeoApply', {
				country     : MAP_SYS.geo_country,
				native      : MAP_SYS.geo_native,
				sede_strong : MAP_SYS.geo_sede_strong,
				force_optout: MAP_SYS.geo_force_optout,
				effType     : MAP_SYS.geo_eff_type
			} );

			this.adoptStoredRefusal();

			this.settleSignalHold();

			if( MAP_SYS.geo_eff_type === 'noblock' )
			{
				// a refusal saved under the earlier cookie name counts as well
				var legacyOptOut = this.legacyRefusal();

				// Absolute precedence: respect pre-existing opt-out or GPC signal.
				if( map_optout_holds() )
				{
					MapLogger.log( 'MAP-GEO', 'mapGeoApply: no-block but opt-out request → respect, no implicit consent' );
					this.applyRefusalSignals( true );
				}
				else if( MAP_Cookie.read( MAP_ACCEPTED_ALL_COOKIE_NAME ) === '-1' )
				{
					MapLogger.log( 'MAP-GEO', 'mapGeoApply: no-block but pre-existing opt-out (-1) → respect, no unblock' );
				}
				else if( map_gpc_active() &&
					!MAP_Cookie.exists( MAP_ACCEPTED_ALL_COOKIE_NAME ) &&
					!MAP_Cookie.exists( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) )
				{
					MapLogger.log( 'MAP-GEO', 'mapGeoApply: no-block, GPC and no choice → refusal recorded, no banner' );
					this.refuseBySignal();
				}
				else if( legacyOptOut )
				{
					MapLogger.log( 'MAP-GEO', 'mapGeoApply: no-block but opt-out (-1) under the earlier name → respect, no unblock' );
					this.applyRefusalSignals();
				}
				else if( map_gpc_active() )
				{
					MapLogger.log( 'MAP-GEO', 'mapGeoApply: no-block, GPC and a stored choice → choice respected' );
				}
				else if( map_refusal_kept() )
				{
					MapLogger.log( 'MAP-GEO', 'mapGeoApply: no-block but kept refusal → refusal written again, no implicit consent' );
					if( this.refuseImplicitConsent() ) this.updateSomeConsentGivenStatus();
				}
				else if( map_reapply_holds( map_us_noblock_visitor() ) &&
					( map_implicit_consent_valid() || ( !MAP_Cookie.exists( MAP_ACCEPTED_ALL_COOKIE_NAME ) && !MAP_Cookie.exists( MAP_ACCEPTED_SOMETHING_COOKIE_NAME ) ) ) )
				{
					// never over a choice the visitor made
					MapLogger.log( 'MAP-GEO', 'mapGeoApply: no-block but refusal to apply again → refusal written again, no implicit consent' );
					if( this.refuseImplicitConsent() ) this.updateSomeConsentGivenStatus();
				}
				else if( MAP_Cookie.read( MAP_ACCEPTED_ALL_COOKIE_NAME ) === '1' )
				{
					// Already in implicit-consent state (return visit): nothing to do.
					MapLogger.log( 'MAP-GEO', 'mapGeoApply: no-block, implicit consent already set (return visit) → no action' );
				}
				else if( map_us_implicit_blocked() )
				{
					MapLogger.log( 'MAP-GEO', 'mapGeoApply: no-block, US zone on a host that cannot keep a refusal → no implicit consent' );
				}
				else if( map_cookie_pending() )
				{
					MapLogger.log( 'MAP-GEO', 'mapGeoApply: no-block, a write still pending → no implicit consent' );
				}
				else
				{
					// opt-out zone: apply implicit accept-all via existing flow.
					var accepted = false;
					try {
						if( this.accept_button && typeof this.accept_button.click === 'function' )
						{
							MapLogger.log( 'MAP-GEO', 'mapGeoApply: no-block → implicit accept-all (triggering Accept button flow: granular consent + gtag update + unblock)' );
							this.iabSetAcceptAllSkips();
							this.implicit_accepting = true;
							try {
								this.accept_button.click();
							}
							finally
							{
								this.implicit_accepting = false;
							}
							accepted = true;
							// accept_close() (run by the button) already finalized banner + widget.
							MAP_SYS.geo_bar_deferred = false;
						}
					}
					catch( e ) { MapLogger.log( 'MAP-GEO', 'mapGeoApply: accept button flow failed → fallback', e ); }

					if( ! accepted )
					{
						// Minimal implicit consent (no granular UI sync).
						MAP_Cookie.set( MAP_ACCEPTED_ALL_COOKIE_NAME, '1', MAP_SYS.map_cookie_expire );
						this.writeRefusalMark( null );
						var implicitGConsent = this.consentWithoutSwitches( 'google', 'accept' );
						if( !implicitGConsent )
						{
							implicitGConsent = {
								ad_storage          : 'granted',
								ad_user_data        : 'granted',
								ad_personalization  : 'granted',
								analytics_storage   : 'granted'
							};
						}
						var recorded = false;
						if( Object.keys( implicitGConsent ).length )
						{
							implicitGConsent = { ...( MAP_SYS.current_gconsent || {} ), ...implicitGConsent };
							this.saveGoogleConsentStatusToCookie( implicitGConsent );
							recorded = this.updateGoogleConsentbyObj( { ...implicitGConsent }, false );
						}
						if( recorded !== true ) this.updateLastConsentRecords();
						MapLogger.log( 'MAP-GEO', 'mapGeoApply: no-block → implicit consent set (fallback minimal), unblocking scripts' );
						this.tryToUnblockScripts( true, null );
					}

					// marks the consent as implicit with the date of the choice just recorded
					var implicitDate = MAP_Cookie.read( MAP_LAST_CONSENT_MODIFY_DATE );
					if( implicitDate ) MAP_Cookie.set( map_implicit_consent_name(), implicitDate, MAP_SYS.map_cookie_expire );
				}

				// the signal honoured in this zone keeps its refusal to apply again
				this.keepSignalReapply();
			}
			else
			{
				MapLogger.log( 'MAP-GEO', 'mapGeoApply: effType=block → prior blocking stays' );

				this.mapGeoWithdrawImplicit();
			}

			// Finalize the banner now that the geo zone is known, unless the accept flow above already did.
			if( MAP_SYS.geo_bar_deferred )
			{
				MAP_SYS.geo_bar_deferred = false;
				MapLogger.log( 'MAP-GEO', 'mapGeoApply: finalizing deferred banner (toggleBar)' );
				this.toggleBar();
			}

			this.updateOptOutStatus();

			// the country is known: the notes on sensitive data and precise geolocation follow it
			this.iabSetAcceptAllSkips();
			this.syncUsSensitiveNote();
			this.syncIabOptOutLock();
		}
		catch( error ) { MapLogger.log( 'MAP-GEO', 'mapGeoApply: ERROR', error ); console.error( error ); }
	},

	// an implicit consent does not hold outside a no-block zone
	mapGeoWithdrawImplicit: function()
	{
		if( this.isSplitPreview() ) return;

		if( map_implicit_consent_valid() && this.revokeImplicitConsent() && ! MAP_SYS.geo_bar_deferred )
		{
			this.toggleBar();
		}
	},

	/**
	 * Derives the effective consent regime from the resolved geo data.
	 *
	 * @param {string} country  ISO alpha-2 lowercase
	 * @param {string} native   'block' | 'noblock'
	 * @returns {string}  'block' | 'noblock'
	 */
	mapGeoEffType: function( country, native )
	{
		var result;
		if( native === 'block' ) { result = 'block'; }
		else if( ! MAP_SYS.geo_sede_strong ) { result = 'noblock'; }
		else if( MAP_SYS.geo_force_optout && MAP_SYS.geo_force_optout[ country ] ) { result = 'noblock'; }
		else { result = 'block'; }
		MapLogger.log( 'MAP-GEO', 'mapGeoEffType(' + country + ', ' + native + ') → ' + result +
			' [sede_strong=' + MAP_SYS.geo_sede_strong + ', forced=' + !!( MAP_SYS.geo_force_optout && MAP_SYS.geo_force_optout[ country ] ) + ']' );
		return result;
	}
}

document.addEventListener( 'DOMContentLoaded', function() {

	try {

		MAP_DCL_REPLICA.start();

		if( typeof map_cookiebar_settings !== 'undefined' )
		{
			map_init_banner();
		}

		setTimeout( function() {

			if( !MAP_SYS.map_initted &&
				typeof map_cookiebar_settings !== 'undefined' )
			{
				try {

					map_init_banner();

				}
				catch( error )
				{
					console.error( error );
				}
			}

		}, 3000 );

		setTimeout( function() {

			MAP_SYS.map_document_load = true;

		}, 5000 );

	}
	catch( error )
	{
		console.error( error );
	}

});

//initializes the banner, waiting for the configuration to be settled
function map_init_banner()
{
	if( MAP_SYS.map_initted )              { return; }
	if( MAP_SYS.map_banner_ready_waiting ) { return; }

	var ready = window.map_banner_ready;

	if( ready && typeof ready.then === 'function' && !MAP_SYS.map_banner_ready_done )
	{
		MAP_SYS.map_banner_ready_waiting = true;

		var done = function() {

			try {

				MAP_SYS.map_banner_ready_waiting = false;
				MAP_SYS.map_banner_ready_done    = true;

				map_init_banner();

			}
			catch( error )
			{
				console.error( error );
			}
		};

		Promise.race( [ ready, new Promise( function( resolve ) { setTimeout( resolve, 1000 ); } ) ] ).then( done, done );

		return;
	}

	if( typeof map_cookiebar_settings === 'undefined' ) { return; }

	if( MAP_SYS?.map_debug ) MapLogger.debug( MAP_SYS.maplog + 'initting' );

	MAP.set({
		settings : map_cookiebar_settings
	});

	MAP_SYS.map_initted = true;

	if( MAP_SYS.map_document_load ) { map_after_init_tasks(); }
}

//tasks that need both the document loaded and the banner initted
function map_after_init_tasks()
{
	if( MAP_SYS.map_after_init_done ) { return; }

	MAP_SYS.map_after_init_done = true;

	if( MAP.isPostMode() ) { return; }

	try {

		if(
			map_ajax &&
			MAP.settings
		)
		{
			if( MAP_SYS?.allow_js_fast_callback && ! MAP_Cookie.read( MAP_TRANSPORT_COOKIE_NAME ) )
			{
			    setTimeout( function() {

			        MAP.sendDiagnosticData()
			            .catch( function() {

			                MAP_Cookie.set( MAP_TRANSPORT_COOKIE_NAME, '1', 7 );

			                if(
			                    (
			                        MAP?.settings?.scan_mode &&
			                        MAP?.settings?.scan_mode == 'learning_mode'
			                    ) ||
			                    (
			                        map_ajax?.force_js_learning_mode == 1
			                    )
			                )
			                {
			                    MAP.sendDetectedKeys();
			                    MAP.checkJsShield();
			                    MAP.checkConsentModeStatus();
			                }
			            });

			    }, 500 );
			}
			else
			{
				if(
					(
					 MAP?.settings?.scan_mode &&
					 MAP?.settings?.scan_mode == 'learning_mode'
					) ||
					(
						map_ajax?.force_js_learning_mode == 1
					)
				)
				{
					MAP.sendDetectedKeys();

					setTimeout( function() {
						MAP.checkJsShield();
						MAP.checkConsentModeStatus();
					}, 800 );
				}

				setTimeout( function() {
					// availability check of the API endpoint.
					MAP.sendDiagnosticData( true ).catch( function() { /* silent */ } );
				}, 800 );
			}
		}

		// Re-evaluate the admin notice once everything has loaded.
		MAP.administratorNotices();
	}
	catch( error )
	{
		console.error( error );
	}
}

//triggered on document load
function map_on_document_load_event()
{
	try {

		MAP_DCL_REPLICA.start();

		MAP_SYS.map_document_load = true;

		if( !MAP_SYS.map_initted &&
				typeof map_cookiebar_settings !== 'undefined' )
		{
			try {

				map_init_banner();

			}
			catch( error )
			{
				console.error( error );
			}
		}

		if( MAP_SYS.map_initted ) { map_after_init_tasks(); }

	}
	catch( error )
	{
		console.error( error );
	}
}

window.addEventListener( 'load', function() {
	if( typeof window.map_on_document_load_event === 'function' )
	{
	    window.map_on_document_load_event();
	}
});

//f. for cloning node attribute to another (only valid attributes)
function cloneNodeAttributeToAnother( $source, dest )
{
	var exclusion_list = [
		'type',
		'src',
		'unblocked_src',
		'class',
		'data-cookie-api-key',
		'data-friendly_name',
		'data-map-held-type',
		//a marker that belongs to the original node only
		'data-mapx-gads',
		'data-map-static-block-processed'
	];

	for( var att, i = 0, atts = $source.attributes, n = atts.length; i < n; i++ )
	{
		att = atts[i];

		if( typeof att.nodeName !== 'undefined' && !exclusion_list.includes( att.nodeName ) )
		{
			dest.setAttribute( att.nodeName, att.nodeValue );
		}
	}

	return dest;
}

//f. animation through anime when present, final state otherwise
function map_animate( params )
{
	if( typeof anime === 'function' ) return anime( params );

	try {
		var targets = params.targets;
		var elems = [];

		if( typeof targets === 'string' ) elems = document.querySelectorAll( targets );
		else if( targets && typeof targets.length === 'number' && !targets.nodeType ) elems = targets;
		else if( targets ) elems = [ targets ];

		for( var i = 0; i < elems.length; i++ )
		{
			var el = elems[ i ];
			if( !el || !el.style ) continue;

			[ 'opacity', 'top', 'left', 'right', 'bottom' ].forEach( function( prop ) {
				if( typeof params[ prop ] !== 'undefined' ) el.style[ prop ] = String( params[ prop ] );
			} );

			if( typeof params.scale !== 'undefined' ) el.style.transform = 'scale(' + params.scale + ')';
		}

		if( typeof params.complete === 'function' ) params.complete( null );
	}
	catch( e )
	{
		console.debug( e );
	}

	return null;
}

//f. stops running animations when anime is present
function map_animate_remove( targets )
{
	if( typeof anime === 'function' && typeof anime.remove === 'function' ) anime.remove( targets );
}

//replays the DOMContentLoaded calls of unblocked scripts to late registrants only
var MAP_DCL_REPLICA = ( function() {
	'use strict';

	var registry = [];
	var installed = false;
	var passthrough = false;
	var permanent = false;
	var tried = false;
	var open = 0;
	var mine = {};

	var marks = window.MAP_DCL_MARKS;
	if( !( marks && typeof marks === 'object' && marks.seen && typeof marks.seen === 'object' ) )
	{
		marks = window.MAP_DCL_MARKS = { seen: { doc: false, win: false } };
	}
	var seen = marks.seen;

	function hasOwn( o, k ) { return Object.prototype.hasOwnProperty.call( o, k ); }

	//original method, resolved up the target's prototype chain at call time
	function original( t, k )
	{
		var p = null;
		try {
			p = Object.getPrototypeOf( t );
			while( p && !hasOwn( p, k ) ) p = Object.getPrototypeOf( p );
		} catch( e ) { p = null; }
		return p ? p[ k ] : EventTarget.prototype[ k ];
	}

	function nativeAdd( t, type, l, o ) { return original( t, 'addEventListener' ).call( t, type, l, o ); }
	function nativeRemove( t, type, l, o ) { return original( t, 'removeEventListener' ).call( t, type, l, o ); }

	function captureOf( o )
	{
		if( o === null || o === undefined ) return false;
		if( typeof o === 'object' || typeof o === 'function' ) return !!o.capture;
		return !!o;
	}
	function isListener( l ) { return typeof l === 'function' || ( !!l && typeof l === 'object' ); }
	function aborted( r ) { return !!( r.signal && r.signal.aborted ); }
	function mark( t ) { if( t === document ) seen.doc = true; else if( t === window ) seen.win = true; }

	function report( err )
	{
		try {
			if( typeof window.reportError === 'function' ) { window.reportError( err ); return; }
		} catch( e ) {}
		setTimeout( function() { throw err; }, 0 );
	}

	//an entry leaves the registry with its abort listener and, when asked, its consumer
	function drop( r, withConsumer )
	{
		var i = registry.indexOf( r );
		if( i >= 0 ) registry.splice( i, 1 );
		if( withConsumer && r.consumer ) { try { nativeRemove( r.t, 'DOMContentLoaded', r.consumer, r.c ); } catch( e ) {} }
		if( r.onAbort ) { try { EventTarget.prototype.removeEventListener.call( r.signal, 'abort', r.onAbort ); } catch( e ) {} r.onAbort = null; }
	}

	function find( t, l, c )
	{
		for( var i = 0; i < registry.length; i++ )
		{
			var r = registry[ i ];
			if( r.t === t && r.l === l && r.c === c )
			{
				if( aborted( r ) ) { drop( r, true ); i--; continue; }
				return r;
			}
		}
		return null;
	}

	function makeAdd()
	{
		return function addEventListener( type, listener ) {
			var options = arguments[ 2 ];
			var target = ( this !== undefined && this !== null ) ? this : window;
			var entry = null;

			if( installed && !passthrough && type === 'DOMContentLoaded' && isListener( listener ) && ( target === document || target === window ) )
			{
				var c = captureOf( options );
				var signal = ( options && typeof options === 'object' && options.signal ) ? options.signal : null;

				if( !( target === window && !c ) && !( signal && signal.aborted ) && find( target, listener, c ) === null )
				{
					var ok = true;
					var dormant = false;

					if( document.readyState === 'loading' ) ok = false;
					else if( hasOwn( document, 'readyState' ) && document.readyState !== 'complete' )
					{
						if( target === document ? seen.doc : seen.win ) dormant = true;
						else ok = false;
					}

					if( ok )
					{
						entry = { t: target, l: listener, c: c, once: !!( options && typeof options === 'object' && options.once ), signal: signal, consumer: null, onAbort: null, dormant: dormant };

						if( entry.once )
						{
							var owner = entry;
							owner.consumer = function() { drop( owner, false ); };
							try { nativeAdd( target, 'DOMContentLoaded', owner.consumer, signal ? { capture: c, once: true, signal: signal } : { capture: c, once: true } ); }
							catch( e ) { owner.consumer = null; }
						}
					}
				}
			}

			var result = original( target, 'addEventListener' ).apply( target, arguments );

			if( entry )
			{
				registry.push( entry );

				if( entry.signal && typeof entry.signal.aborted === 'boolean' )
				{
					var aborting = entry;
					aborting.onAbort = function() { drop( aborting, false ); };
					try { EventTarget.prototype.addEventListener.call( aborting.signal, 'abort', aborting.onAbort, { once: true } ); }
					catch( e ) { aborting.onAbort = null; }
				}
			}

			return result;
		};
	}

	function makeRemove()
	{
		return function removeEventListener( type, listener ) {
			var options = arguments[ 2 ];
			var target = ( this !== undefined && this !== null ) ? this : window;
			var result = original( target, 'removeEventListener' ).apply( target, arguments );

			if( type === 'DOMContentLoaded' )
			{
				var r = find( target, listener, captureOf( options ) );
				if( r ) drop( r, true );
			}

			return result;
		};
	}

	function restore()
	{
		var clean = true;

		[ [ document, 'addEventListener', mine.da ], [ window, 'addEventListener', mine.wa ], [ document, 'removeEventListener', mine.dr ], [ window, 'removeEventListener', mine.wr ] ].forEach( function( x ) {
			try {
				if( x[ 2 ] && x[ 0 ][ x[ 1 ] ] === x[ 2 ] ) delete x[ 0 ][ x[ 1 ] ];
				else if( x[ 2 ] && hasOwn( x[ 0 ], x[ 1 ] ) ) clean = false;
			} catch( e ) { clean = false; }
		});

		registry.slice().forEach( function( r ) { drop( r, true ); } );
		installed = false;
		if( !clean ) passthrough = true;
	}

	function install()
	{
		if( hasOwn( document, 'addEventListener' ) || hasOwn( window, 'addEventListener' ) ||
			hasOwn( document, 'removeEventListener' ) || hasOwn( window, 'removeEventListener' ) ) return false;

		try {
			mine.da = makeAdd();
			mine.wa = makeAdd();
			mine.dr = makeRemove();
			mine.wr = makeRemove();
			document.addEventListener = mine.da;
			window.addEventListener = mine.wa;
			document.removeEventListener = mine.dr;
			window.removeEventListener = mine.wr;
			if( document.addEventListener !== mine.da || window.addEventListener !== mine.wa ||
				document.removeEventListener !== mine.dr || window.removeEventListener !== mine.wr ) { restore(); return false; }
		}
		catch( e )
		{
			try { restore(); } catch( e2 ) {}
			return false;
		}

		installed = true;
		return true;
	}

	function blockedWait()
	{
		try {
			return document.querySelectorAll( 'script.my_agile_privacy_activate.autoscan_mode.map_src_script_blocked.mapWait[data-cookie-api-key]:not(._is_activated), script.my_agile_privacy_activate.autoscan_mode.map_inline_script_blocked.mapWait[data-cookie-api-key]:not(._is_activated)' ).length > 0;
		} catch( e ) { return false; }
	}

	//a shield pattern still able to block a script as mapWait
	function configWait()
	{
		try {
			var cfg = ( typeof map_full_config !== 'undefined' && map_full_config ) ? map_full_config : null;
			var added = cfg ? cfg.shield_added_pattern : null;
			if( !added || typeof added !== 'object' ) return false;

			var key_map = ( cfg.cookie_api_key_remote_id_map_active && typeof cfg.cookie_api_key_remote_id_map_active === 'object' ) ? cfg.cookie_api_key_remote_id_map_active : {};
			var without_notification = ( cfg.cookie_api_key_remote_id_map_blocked_without_notification && typeof cfg.cookie_api_key_remote_id_map_blocked_without_notification === 'object' ) ? cfg.cookie_api_key_remote_id_map_blocked_without_notification : {};
			var not_to_block = Array.isArray( cfg.cookie_api_key_not_to_block ) ? cfg.cookie_api_key_not_to_block : [];
			var accepted_all = MAP_Cookie.read( MAP_ACCEPTED_ALL_COOKIE_NAME ) == '1';
			var lists = [ added.js_patterns_src, added.js_patterns_code ];

			for( var i = 0; i < lists.length; i++ )
			{
				if( !Array.isArray( lists[ i ] ) ) continue;

				for( var j = 0; j < lists[ i ].length; j++ )
				{
					var item = lists[ i ][ j ];
					if( !item || typeof item.on_block_add_classes !== 'string' ) continue;
					if( ( ' ' + item.on_block_add_classes + ' ' ).indexOf( ' mapWait ' ) < 0 ) continue;

					if( typeof item.key !== 'string' || not_to_block.indexOf( item.key ) >= 0 ) continue;

					//same outcome as the shield: blocked unless accepted, an unknown key only when blocked without notification
					if( typeof key_map[ item.key ] === 'string' )
					{
						if( !( MAP_Cookie.read( key_map[ item.key ] ) == '1' || accepted_all ) ) return true;
					}
					else if( without_notification[ item.key ] )
					{
						return true;
					}
				}
			}
		} catch( e ) {}

		return false;
	}

	function fixedEvent()
	{
		var ev = new Event( 'DOMContentLoaded' );
		var state = { current: null, immediate: false };
		var stopImmediate = ev.stopImmediatePropagation;

		Object.defineProperty( ev, 'target', { get: function() { return document; } } );
		Object.defineProperty( ev, 'srcElement', { get: function() { return document; } } );
		Object.defineProperty( ev, 'currentTarget', { get: function() { return state.current; } } );
		Object.defineProperty( ev, 'eventPhase', { get: function() { return state.current === window ? 1 : ( state.current ? 2 : 0 ); } } );
		Object.defineProperty( ev, 'stopImmediatePropagation', { value: function() { state.immediate = true; return stopImmediate.call( ev ); } } );

		return { ev: ev, state: state };
	}

	function live( r, awake )
	{
		if( r.dormant )
		{
			if( !awake ) return false;
			r.dormant = false;
		}
		return true;
	}

	function callOne( r, fixed )
	{
		if( registry.indexOf( r ) < 0 ) return;
		if( aborted( r ) ) { drop( r, true ); return; }

		if( r.once )
		{
			drop( r, true );
			try { nativeRemove( r.t, 'DOMContentLoaded', r.l, r.c ); } catch( e ) {}
		}

		fixed.state.current = r.t;

		try {
			if( typeof r.l === 'function' ) r.l.call( r.t, fixed.ev );
			else if( typeof r.l.handleEvent === 'function' ) r.l.handleEvent( fixed.ev );
			else throw new TypeError( 'handleEvent is not a function' );
		}
		catch( err ) { report( err ); }
	}

	//one instant: window capture, document capture, document bubble, each photographed when reached
	function tick()
	{
		var fixed = fixedEvent();
		var awake = document.readyState === 'complete';
		var phases = [
			function( r ) { return r.t === window && r.c; },
			function( r ) { return r.t === document && r.c; },
			function( r ) { return r.t === document && !r.c; }
		];

		for( var p = 0; p < phases.length; p++ )
		{
			if( p > 0 && fixed.ev.cancelBubble ) return;

			var list = registry.filter( function( r ) { return phases[ p ]( r ) && live( r, awake ); } );

			for( var i = 0; i < list.length; i++ )
			{
				callOne( list[ i ], fixed );
				if( fixed.state.immediate ) return;
			}
		}
	}

	function probe( e ) { if( e.type === 'DOMContentLoaded' ) return; mark( e.target ); }
	function annotate( e ) { mark( e.target ); }

	try {
		document.addEventListener( 'DOMContentLoaded', probe );
		window.addEventListener( 'DOMContentLoaded', probe );
	} catch( e ) {}

	try { nativeAdd( window, 'rocket-DOMContentLoaded', annotate, true ); } catch( e ) {}

	return {
		//once per page, at the start of the frontend
		start: function() {
			if( tried ) return;
			tried = true;
			try {
				var cfg = configWait();
				if( !cfg && !blockedWait() ) return;
				if( install() && cfg ) permanent = true;
			} catch( e ) { console.debug( e ); }
		},
		//the handle stays bound to this instance, even if the frontend is evaluated again
		arm: function() {
			var handle = {
				on: installed,
				active: function() { return installed; },
				tick: tick,
				done: function() {
					if( !handle.on ) return;
					handle.on = false;
					open--;
					if( open <= 0 && installed )
					{
						open = 0;
						if( !permanent && !blockedWait() ) restore();
					}
				}
			};
			if( installed ) open++;
			return handle;
		}
	};
} )();

//places what a re-executed script writes where the parser would have placed it
var MAP_WRITE_REPLAY = ( function() {
	'use strict';

	var HTML_NS = 'http://www.w3.org/1999/xhtml';
	var RAW = { script: 1, style: 1, textarea: 1, title: 1, iframe: 1, noscript: 1, xmp: 1, noembed: 1, noframes: 1, plaintext: 1 };
	var EMPTY = { area: 1, base: 1, br: 1, col: 1, embed: 1, hr: 1, img: 1, input: 1, link: 1, meta: 1, param: 1, source: 1, track: 1, wbr: 1, keygen: 1, basefont: 1, bgsound: 1, frame: 1, html: 1, head: 1, body: 1 };
	var SIBLING = { p: 1, li: 1, option: 1, optgroup: 1, dt: 1, dd: 1, tr: 1, td: 1, th: 1 };
	var WAIT_MS = 10000;
	var JS_TYPES = [ '', 'text/javascript', 'application/javascript', 'application/ecmascript', 'application/x-ecmascript', 'application/x-javascript', 'text/ecmascript', 'text/javascript1.0', 'text/javascript1.1', 'text/javascript1.2', 'text/javascript1.3', 'text/javascript1.4', 'text/javascript1.5', 'text/jscript', 'text/livescript', 'text/x-ecmascript', 'text/x-javascript' ];

	var contexts = ( typeof WeakMap === 'function' ) ? new WeakMap() : null;
	var installed = null;
	var open = 0;
	var headTail = null;
	var idle = function() {};

	function hasOwn( o, k ) { return Object.prototype.hasOwnProperty.call( o, k ); }
	function isSpace( c ) { return c === ' ' || c === '\t' || c === '\n' || c === '\r' || c === '\f'; }
	function isAlpha( c ) { return ( c >= 'a' && c <= 'z' ) || ( c >= 'A' && c <= 'Z' ); }

	//end of a tag from the first character after its name: { end, self }, or null while the tag is incomplete
	function tagEnd( s, j )
	{
		var n = s.length;
		var self = false;

		while( j < n )
		{
			var c = s.charAt( j );

			if( c === '>' ) return { end: j + 1, self: self };
			if( c === '/' ) { self = true; j++; continue; }

			self = false;

			if( isSpace( c ) ) { j++; continue; }

			j++;
			while( j < n && !isSpace( s.charAt( j ) ) && '/>='.indexOf( s.charAt( j ) ) < 0 ) j++;
			while( j < n && isSpace( s.charAt( j ) ) ) j++;

			if( j < n && s.charAt( j ) === '=' )
			{
				j++;
				while( j < n && isSpace( s.charAt( j ) ) ) j++;
				if( j >= n ) return null;

				var q = s.charAt( j );

				if( q === '"' || q === "'" )
				{
					var e = s.indexOf( q, j + 1 );
					if( e < 0 ) return null;
					j = e + 1;
				}
				else if( q !== '>' )
				{
					while( j < n && !isSpace( s.charAt( j ) ) && s.charAt( j ) !== '>' ) j++;
				}
			}
		}

		return null;
	}

	//end of the tag that closes a script whose text starts at i, through its escaped states: { end, self }, or null while still open
	function scriptShut( s, i )
	{
		var low = s.slice( i ).replace( /[A-Z]+/g, function( x ) { return x.toLowerCase(); } );
		var state = 0;
		var at = 0;

		while( true )
		{
			var lt = low.indexOf( '<', at );
			var dd = state ? low.indexOf( '-->', at ) : -1;

			if( dd >= 0 && ( lt < 0 || dd < lt ) ) { state = 0; at = dd + 3; continue; }
			if( lt < 0 ) return null;

			at = lt + 1;

			if( state === 0 && low.substr( lt, 4 ) === '<!--' ) { state = 1; at = lt + 2; continue; }

			var closing = low.charAt( lt + 1 ) === '/';
			var p = lt + ( closing ? 2 : 1 );

			if( low.substr( p, 6 ) !== 'script' ) continue;
			if( p + 6 >= low.length ) return null;

			var ac = low.charAt( p + 6 );

			if( !isSpace( ac ) && ac !== '/' && ac !== '>' ) continue;

			at = p + 6;

			if( !closing ) { if( state === 1 ) state = 2; continue; }
			if( state === 2 ) { state = 1; continue; }

			return tagEnd( s, i + p + 6 );
		}
	}

	//true when no tag, comment, raw text or non-void element is left open; the scan resumes from st
	function complete( s, st )
	{
		var stack = st.stack;
		var n = s.length;
		var i = st.pos;

		while( i < n )
		{
			var lt = s.indexOf( '<', i );
			if( lt < 0 ) { i = n; break; }

			st.pos = lt;
			i = lt + 1;
			if( i >= n ) return false;

			var c = s.charAt( i );

			if( c === '!' && s.substr( i + 1, 2 ) === '--' )
			{
				var ce = s.indexOf( '-->', i + 1 );
				if( ce < 0 ) return false;
				i = ce + 3;
				continue;
			}

			if( c === '!' || c === '?' )
			{
				var be = s.indexOf( '>', i );
				if( be < 0 ) return false;
				i = be + 1;
				continue;
			}

			var closing = false;

			if( c === '/' )
			{
				if( i + 1 >= n ) return false;

				if( !isAlpha( s.charAt( i + 1 ) ) )
				{
					var xe = s.indexOf( '>', i );
					if( xe < 0 ) return false;
					i = xe + 1;
					continue;
				}

				closing = true;
				i++;
			}
			else if( !isAlpha( c ) )
			{
				continue;
			}

			var j = i;
			while( j < n && !isSpace( s.charAt( j ) ) && s.charAt( j ) !== '/' && s.charAt( j ) !== '>' ) j++;
			if( j >= n ) return false;

			var name = s.slice( i, j ).toLowerCase();
			var t = tagEnd( s, j );
			if( !t ) return false;
			i = t.end;

			if( closing )
			{
				var k = stack.lastIndexOf( name );
				if( k >= 0 ) stack.length = k;
				continue;
			}

			if( name === 'script' )
			{
				var sc = scriptShut( s, i );
				if( !sc ) return false;
				i = sc.end;
				continue;
			}

			if( RAW[ name ] )
			{
				var tail = s.slice( i ).replace( /[A-Z]+/g, function( x ) { return x.toLowerCase(); } );
				var from = 0;
				var shut = null;

				while( shut === null )
				{
					var r = tail.indexOf( '</' + name, from );
					if( r < 0 ) return false;

					var after = i + r + 2 + name.length;
					if( after >= n ) return false;

					var ac = s.charAt( after );

					if( isSpace( ac ) || ac === '/' || ac === '>' )
					{
						shut = tagEnd( s, after );
						if( !shut ) return false;
					}
					else
					{
						from = r + 2 + name.length;
					}
				}

				i = shut.end;
				continue;
			}

			if( EMPTY[ name ] ) continue;
			if( t.self && ( name === 'svg' || name === 'math' || stack.indexOf( 'svg' ) >= 0 || stack.indexOf( 'math' ) >= 0 ) ) continue;
			if( SIBLING[ name ] && stack.length && stack[ stack.length - 1 ] === name ) continue;

			stack.push( name );
		}

		st.pos = i;
		return stack.length === 0;
	}

	//how the parser would run the script: 'classic', 'module' or null
	function kind( s )
	{
		var t = s.getAttribute( 'type' );
		var l = s.getAttribute( 'language' );

		if( t === null && l !== null && l !== '' ) t = ( 'text/' + l ).toLowerCase();
		else t = ( t === null ) ? '' : String( t ).toLowerCase();

		if( t === 'module' ) return 'module';
		if( s.getAttribute( 'type' ) !== null ) t = t.trim();
		if( JS_TYPES.indexOf( t ) < 0 || s.hasAttribute( 'nomodule' ) ) return null;

		if( s.hasAttribute( 'for' ) && s.hasAttribute( 'event' ) )
		{
			var f = String( s.getAttribute( 'for' ) ).trim().toLowerCase();
			var e = String( s.getAttribute( 'event' ) ).trim().toLowerCase();

			if( f !== 'window' || ( e !== 'onload' && e !== 'onload()' ) ) return null;
		}

		return 'classic';
	}

	//an external script that will fire load or error
	function runs( s )
	{
		return s.isConnected && s.hasAttribute( 'src' ) && kind( s ) !== null;
	}

	function blocking( s )
	{
		return runs( s ) && kind( s ) === 'classic' && !s.hasAttribute( 'async' );
	}

	//a script that never loads stops holding the queue
	function guard( ctx )
	{
		ctx.timer = setTimeout( function() { finish( ctx ); }, WAIT_MS );
	}

	function makeWrite( orig, ln )
	{
		return function write() {
			var cs = document.currentScript;
			var ctx = ( this === document && cs && contexts ) ? contexts.get( cs ) : null;

			if( !ctx || ctx.closed ) return orig.apply( this, arguments );

			ctx.buf += Array.prototype.map.call( arguments, String ).join( '' ) + ( ln ? '\n' : '' );

			if( complete( ctx.buf, ctx.scan ) ) flush( ctx );
		};
	}

	function uninstall()
	{
		var x = installed;
		if( !x ) return;

		installed = null;

		[ [ 'write', x.w ], [ 'writeln', x.wl ] ].forEach( function( p ) {
			try {
				if( !p[ 1 ].mine || document[ p[ 0 ] ] !== p[ 1 ].mine ) return;
				if( p[ 1 ].own ) document[ p[ 0 ] ] = p[ 1 ].orig;
				else delete document[ p[ 0 ] ];
			} catch( e ) {}
		});
	}

	//own properties on document only, never on the prototype
	function install()
	{
		if( installed ) return true;
		if( !contexts ) return false;

		try {
			var x = {
				w: { own: hasOwn( document, 'write' ), orig: document.write, mine: null },
				wl: { own: hasOwn( document, 'writeln' ), orig: document.writeln, mine: null }
			};

			if( typeof x.w.orig !== 'function' || typeof x.wl.orig !== 'function' ) return false;

			x.w.mine = makeWrite( x.w.orig, false );
			x.wl.mine = makeWrite( x.wl.orig, true );
			installed = x;

			document.write = x.w.mine;
			document.writeln = x.wl.mine;

			if( document.write !== x.w.mine || document.writeln !== x.wl.mine ) { uninstall(); return false; }
		}
		catch( e )
		{
			uninstall();
			return false;
		}

		return true;
	}

	//empty text node after the anchor; for an anchor in the head, at the start of the body
	function mark( anchor )
	{
		var body = document.body;
		var b = document.createTextNode( '' );

		if( anchor && anchor.parentNode && !( document.head && document.head.contains( anchor ) ) )
		{
			anchor.parentNode.insertBefore( b, anchor.nextSibling );
			return b;
		}

		if( !body ) return null;

		if( anchor && anchor.parentNode )
		{
			body.insertBefore( b, ( headTail && headTail.parentNode === body ) ? headTail.nextSibling : body.firstChild );
			headTail = b;
			return b;
		}

		body.appendChild( b );
		return b;
	}

	function make( script, parent, bookmark )
	{
		var ctx = { parent: parent, bookmark: bookmark, buf: '', scan: { pos: 0, stack: [] }, queue: [], waiting: null, ended: false, closed: false, draining: false, timer: null };

		contexts.set( script, ctx );
		open++;

		return ctx;
	}

	//parsed in the page's context, scripts taken out, inserted before the bookmark
	function flush( ctx )
	{
		var html = ctx.buf;
		ctx.buf = '';
		ctx.scan = { pos: 0, stack: [] };

		if( html === '' ) return;

		var b = ctx.bookmark;
		var at = ( b && b.isConnected ) ? b : null;
		var host = ( at && at.parentNode && at.parentNode.nodeType === 1 ) ? at.parentNode : document.body;

		if( !host ) return;

		var range = document.createRange();
		range.selectNodeContents( host );

		var frag = range.createContextualFragment( html );
		var found = frag.querySelectorAll( 'script' );

		for( var i = 0; i < found.length; i++ )
		{
			var ph = document.createComment( '' );
			found[ i ].parentNode.replaceChild( ph, found[ i ] );

			if( found[ i ].namespaceURI === HTML_NS ) ctx.queue.push( { ph: ph, el: found[ i ] } );
		}

		if( at ) at.parentNode.insertBefore( frag, at );
		else document.body.appendChild( frag );

		drain( ctx );
	}

	//a written script recreated through the page's createElement, in place of its placeholder
	function start( ctx, item )
	{
		var ph = item.ph;
		var el = item.el;

		if( !ph.parentNode ) return;

		var s = document.createElement( 'script' );
		var a = el.attributes;

		for( var i = 0; i < a.length; i++ )
		{
			try { s.setAttribute( a[ i ].name, a[ i ].value ); } catch( e ) {}
		}

		if( el.nonce && !s.nonce ) s.nonce = el.nonce;

		s.text = el.text;

		var child = make( s, ctx, document.createTextNode( '' ) );
		var done = function() { finish( child ); };

		ph.parentNode.insertBefore( child.bookmark, ph.nextSibling );
		s.addEventListener( 'load', done );
		s.addEventListener( 'error', done );

		ph.parentNode.replaceChild( s, ph );

		if( runs( s ) )
		{
			guard( child );
			if( blocking( s ) ) ctx.waiting = child;
		}
		else
		{
			//an inline script that has run is not taken up again
			if( !s.hasAttribute( 'src' ) && kind( s ) !== null ) s.classList.add( '_is_activated' );

			finish( child );
			if( !child.closed ) ctx.waiting = child;
		}
	}

	function drain( ctx )
	{
		if( ctx.draining ) return;

		ctx.draining = true;

		try {
			while( !ctx.waiting && ctx.queue.length )
			{
				try { start( ctx, ctx.queue.shift() ); }
				catch( e ) { console.error( e ); }
			}
		}
		finally {
			ctx.draining = false;
		}

		settle( ctx );
	}

	function finish( ctx )
	{
		if( ctx.ended ) return;

		ctx.ended = true;

		if( ctx.buf !== '' )
		{
			try { flush( ctx ); } catch( e ) { console.error( e ); }
		}

		settle( ctx );
	}

	function settle( ctx )
	{
		if( ctx.closed || !ctx.ended || ctx.waiting || ctx.queue.length || ctx.draining ) return;

		ctx.closed = true;

		if( ctx.timer ) clearTimeout( ctx.timer );

		var b = ctx.bookmark;

		if( b === headTail ) headTail = b.previousSibling;
		if( b && b.parentNode ) b.parentNode.removeChild( b );

		open--;

		var p = ctx.parent;

		if( p && p.waiting === ctx )
		{
			p.waiting = null;
			drain( p );
		}

		if( open <= 0 )
		{
			open = 0;
			uninstall();
		}
	}

	//called right before the script enters the page; the returned function marks its end
	function begin( anchor, script, external )
	{
		try {
			if( !script || !install() ) return idle;

			var b = mark( anchor );

			if( !b )
			{
				if( open <= 0 ) uninstall();
				return idle;
			}

			var ctx = make( script, null, b );

			if( external )
			{
				var done = function() { finish( ctx ); };
				script.addEventListener( 'load', done );
				script.addEventListener( 'error', done );
				guard( ctx );
			}

			return function() { finish( ctx ); };
		}
		catch( e )
		{
			console.debug( e );
			return idle;
		}
	}

	return {
		begin: begin,
		//true for a type attribute value the parser runs as a classic script
		jsType: function( t ) { return JS_TYPES.indexOf( String( t ).trim().toLowerCase() ) >= 0; },
		//inserts a re-executed script; an inline one ends with the insertion, an external one with its load or error
		run: function( anchor, script, external, insert ) {
			var end = begin( anchor, script, external );

			try { insert(); }
			catch( e ) { end(); throw e; }

			if( !external || !runs( script ) ) end();
		},
		//each script of the fragment is its own anchor
		fragment: function( frag, insert ) {
			var ends = [];

			try {
				var found = frag.querySelectorAll( 'script' );

				for( var i = 0; i < found.length; i++ )
				{
					if( found[ i ].namespaceURI !== HTML_NS ) continue;

					var ext = found[ i ].hasAttribute( 'src' );
					ends.push( { s: found[ i ], ext: ext, end: begin( found[ i ], found[ i ], ext ) } );
				}
			}
			catch( e ) { console.debug( e ); }

			try { insert(); }
			finally {
				ends.forEach( function( x ) { if( !x.ext || !runs( x.s ) ) x.end(); } );
			}
		}
	};
} )();

//holds the scripts of a service until the page's delayed jQuery has arrived
var MAP_JQ_WAIT = ( function() {
	'use strict';

	var AFTER_JQ_MS = 10000;
	var NO_JQ_MS = 10000;
	var POLL_MS = 100;
	var IDLE_POLL_MS = 500;
	var jsType = MAP_WRITE_REPLAY.jsType;
	var CORE = /(^|\/)jquery(-\d+(\.\d+)*)?(\.slim)?(\.min)?\.js([?#]|$)/i;
	var USES = /\bjQuery\b|(^|[^\w$.'"])\$\s*(\(|\.[A-Za-z_])/;
	var SRC_IN_CODE = /<script\b[^>]*?\bsrc\s*=\s*["']?([^"'\s>]+)/gi;
	var TAGS = 'script[id="jquery-core-js"], script[src*="jquery" i], script[data-src*="jquery" i], script[data-rocket-src*="jquery" i]';

	//shared by every evaluation of this file
	var st = window.MAP_JQ_WAIT_STATE;

	if( !( st && typeof st === 'object' && Array.isArray( st.queue ) ) )
	{
		st = window.MAP_JQ_WAIT_STATE = { queue: [], timer: null, listening: false, seq: 0, ends: { rocket: 0, ls: 0 }, seen: 0, gone: 0 };
	}

	//a full jQuery, not a stub that only queues ready callbacks
	function real()
	{
		try {
			var j = window.jQuery;
			return typeof j === 'function' && !!j.fn && typeof j.fn.jquery === 'string';
		} catch( e ) { return false; }
	}

	//the page's own jQuery tags, never one held by the plugin
	function tags()
	{
		var out = [];

		try {
			document.querySelectorAll( TAGS ).forEach( function( s ) {
				if( s.classList.contains( 'my_agile_privacy_activate' ) ) return;

				if( s.id === 'jquery-core-js' ||
					CORE.test( s.getAttribute( 'src' ) || '' ) ||
					CORE.test( s.getAttribute( 'data-src' ) || '' ) ||
					CORE.test( s.getAttribute( 'data-rocket-src' ) || '' ) ) out.push( s );
			});
		} catch( e ) {}

		return out;
	}

	//a tag an optimizer has not run yet
	function delayed( s )
	{
		if( !s.hasAttribute( 'src' ) && ( s.hasAttribute( 'data-src' ) || s.hasAttribute( 'data-rocket-src' ) ) ) return true;

		var t = s.getAttribute( 'type' );
		if( t === null ) return false;

		t = String( t ).trim().toLowerCase();
		return t !== 'module' && !jsType( t );
	}

	//remembers that the page's jQuery went through an optimizer's queue, and through LiteSpeed's
	function observe( ts )
	{
		try {
			if( real() ) return;
			( ts || tags() ).forEach( function( s ) {
				if( !delayed( s ) ) return;
				st.delayedSeen = true;
				var t = String( s.getAttribute( 'type' ) || '' ).trim().toLowerCase();
				if( t === 'litespeed/javascript' ) st.lsSeen = true;
				if( s.hasAttribute( 'data-rocket-src' ) || /rocketlazyloadscript$/.test( t ) ) st.rocketSeen = true;
			});
		} catch( e ) { console.debug( e ); }
	}

	function waiting()
	{
		if( real() ) return false;
		var ts = tags();
		observe( ts );
		return ts.length > 0;
	}

	//a path segment named after jQuery
	function usesFile( u )
	{
		if( typeof u !== 'string' || !u ) return false;

		var p = u.replace( /^([a-z][\w+.-]*:)?\/\/[^\/]*/i, '' ).split( /[?#]/ )[ 0 ].split( '/' );

		for( var i = 0; i < p.length; i++ )
		{
			var x = p[ i ].toLowerCase();
			if( x === 'jquery' || x.indexOf( 'jquery.' ) === 0 || x.indexOf( 'jquery-' ) === 0 ) return true;
		}

		return false;
	}

	function uses( n )
	{
		try {
			if( n.tagName === 'TEXTAREA' )
			{
				var code = String( n.value || '' );
				if( USES.test( code ) ) return true;

				SRC_IN_CODE.lastIndex = 0;
				var m;
				while( ( m = SRC_IN_CODE.exec( code ) ) !== null )
				{
					if( usesFile( m[ 1 ] ) ) return true;
				}
				return false;
			}

			if( n.classList.contains( 'map_src_script_blocked' ) )
			{
				return n.classList.contains( 'map_needs_jquery' ) || usesFile( n.getAttribute( 'unblocked_src' ) );
			}

			return USES.test( n.textContent || '' );
		} catch( e ) { return false; }
	}

	//Rocket's queue, only when it delayed jQuery
	function rocketQueue()
	{
		if( !st.rocketSeen ) return false;
		try { return !!document.querySelector( 'script[type$="rocketlazyloadscript"], script[data-rocket-status]' ); } catch( e ) { return false; }
	}

	//LiteSpeed's queue, only when it delayed jQuery and has not finished
	function liteSpeedQueue()
	{
		return typeof window.litespeed_load_delayed_js === 'function' && !!st.lsSeen && !st.ends.ls;
	}

	//jQuery has run, but the queue that delayed it has not finished yet
	function queueOpen()
	{
		if( !st.delayedSeen || st.stalled || !real() ) return false;
		return liteSpeedQueue() || ( !st.ends.rocket && rocketQueue() );
	}

	function stop()
	{
		if( st.timer !== null )
		{
			clearTimeout( st.timer );
			st.timer = null;
		}
	}

	function release( g )
	{
		g.nodes.forEach( function( n ) { try { n.classList.remove( '_map_jq_wait' ); } catch( e ) {} } );

		var ok = false;
		try { ok = !!g.consent(); } catch( e ) { console.debug( e ); }

		try {
			if( ok ) g.run();
			else if( typeof g.drop === 'function' ) g.drop();
		}
		catch( e ) { console.error( e ); }
	}

	//the head of the queue decides for the whole queue; true while a jQuery tag is still delayed
	function decide()
	{
		if( !st.queue.length ) { stop(); return false; }

		var now = Date.now();
		var j = real();
		var ts = j ? [] : tags();
		var held = false;

		for( var i = 0; i < ts.length; i++ )
		{
			if( delayed( ts[ i ] ) ) { held = true; break; }
		}

		if( held ) observe( ts );

		if( j ) { if( !st.seen ) st.seen = now; } else { st.seen = 0; }
		if( !j && !held ) { if( !st.gone ) st.gone = now; } else { st.gone = 0; }

		var h = st.queue[ 0 ];
		var finished = ( h.rocket && st.ends.rocket > h.seq ) ||
			( h.ls && st.ends.ls > h.seq );
		var late = j && now - st.seen >= AFTER_JQ_MS;
		var go = finished ||
			( j && !h.rocket && !h.ls ) ||
			late ||
			( !j && !held && now - st.gone >= NO_JQ_MS );

		if( !go ) return held;

		//a queue that did not finish within the margin is not waited for again
		if( late && !finished && ( h.rocket || h.ls ) ) st.stalled = true;

		stop();
		st.queue.splice( 0 ).forEach( release );
		return false;
	}

	//a failing check releases as without the wait, so the queue never stays held
	function check()
	{
		try { return decide(); }
		catch( e )
		{
			console.debug( e );
			stop();
			st.queue.splice( 0 ).forEach( release );
			return false;
		}
	}

	function tick()
	{
		st.timer = null;
		var held = check();
		if( st.queue.length && st.timer === null ) st.timer = setTimeout( tick, held ? IDLE_POLL_MS : POLL_MS );
	}

	//a group that cannot be queued runs as without the wait
	function hold( g )
	{
		try {
			if( !st.queue.length ) { st.seen = 0; st.gone = 0; }

			g.seq = ++st.seq;
			g.rocket = rocketQueue();
			g.ls = liteSpeedQueue();
			g.nodes.forEach( function( n ) { n.classList.add( '_map_jq_wait' ); } );

			st.queue.push( g );

			if( st.timer === null ) st.timer = setTimeout( tick, POLL_MS );
		}
		catch( e )
		{
			console.debug( e );
			if( st.queue.indexOf( g ) < 0 ) release( g );
		}
	}

	if( !st.listening )
	{
		st.listening = true;

		var ended = function( k ) {
			return function() {
				st.ends[ k ] = ++st.seq;
				if( st.queue.length ) setTimeout( check, 0 );
			};
		};

		try {
			window.addEventListener( 'rocket-allScriptsLoaded', ended( 'rocket' ) );
			window.addEventListener( 'DOMContentLiteSpeedLoaded', ended( 'ls' ) );
			document.addEventListener( 'DOMContentLiteSpeedLoaded', ended( 'ls' ) );
		} catch( e ) { console.debug( e ); }
	}

	//own guard: an older evaluation may have set listening without this
	if( !st.observing )
	{
		st.observing = true;
		document.addEventListener( 'DOMContentLoaded', function() { observe(); } );
	}

	observe();

	return {
		held: function( list ) {
			return list.some( function( n ) { return n.classList.contains( '_map_jq_wait' ); } );
		},
		//a failing check means no wait, as without it
		needs: function( list ) {
			try { return list.length > 0 && list.some( uses ) && ( waiting() || st.queue.length > 0 || queueOpen() ); }
			catch( e ) { console.debug( e ); return false; }
		},
		hold: hold
	};
} )();

//f. for dom element recreating and previous event removal
function internalRecreateNode( el, withChildren ){
	try {

		if(withChildren) {
			el.parentNode.replaceChild(el.cloneNode(true), el);
		}
		else
		{
			var newEl = el.cloneNode(false);
			while (el.hasChildNodes()) newEl.appendChild(el.firstChild);
			el.parentNode.replaceChild(newEl, el);
		}
	} catch( e )
	{
		console.debug( e );
	}
}

//f. swaps two nodes without the change event a browser fires on a focused field taken out of the page
function map_replace_quietly( fresh, old )
{
	var quiet = function( e ) { if( e.isTrusted ) e.stopImmediatePropagation(); };
	document.addEventListener( 'change', quiet, true );
	try {
		old.parentNode.replaceChild( fresh, old );
	}
	finally {
		document.removeEventListener( 'change', quiet, true );
	}
}

//f. puts a form's clone in its place, keeping what the visitor already entered and the focus
function map_carry_form_state( form, clone )
{
	var fields_selector = 'input, select, textarea, button';
	var from = form.querySelectorAll( fields_selector );
	var to = clone.querySelectorAll( fields_selector );
	var focus_index = -1;
	var selection = null;

	for( var i = 0; i < from.length && i < to.length; i++ )
	{
		try {
			if( from[ i ].tagName === 'SELECT' )
			{
				for( var j = 0; j < from[ i ].options.length && j < to[ i ].options.length; j++ )
				{
					to[ i ].options[ j ].selected = from[ i ].options[ j ].selected;
				}
			}
			else if( from[ i ].type === 'file' && from[ i ].files && from[ i ].files.length )
			{
				to[ i ].files = from[ i ].files;
			}

			if( from[ i ] === document.activeElement )
			{
				focus_index = i;
				if( typeof from[ i ].selectionStart === 'number' ) selection = [ from[ i ].selectionStart, from[ i ].selectionEnd ];
			}
		}
		catch( e ) {
			console.debug( e );
		}
	}

	map_replace_quietly( clone, form );

	if( focus_index >= 0 && to[ focus_index ] )
	{
		var target = to[ focus_index ];

		try {
			target.focus( { preventScroll: true } );
			if( selection )
			{
				target.setSelectionRange( selection[ 0 ], selection[ 1 ] );
			}
			else if( target.tagName === 'INPUT' && ( target.type === 'email' || target.type === 'number' ) && !( target.validity && target.validity.badInput ) )
			{
				//no caret api on these types: the caret goes back to the end
				var value = target.value;
				target.value = '';
				target.value = value;
			}
		}
		catch( e ) {
			console.debug( e );
		}
	}
}

//wpcf7
function map_trigger_custom_patch_1()
{
	MapLogger.debug( MAP_SYS.maplog + 'map_trigger_custom_patch_1' );

	var recreated = [];
	var focused = document.activeElement;

	try {
		if( typeof wpcf7 === 'object' && wpcf7 && typeof wpcf7.init === 'function' )
		{
			//every form recreated, without the spinners already added
			document.querySelectorAll( '.wpcf7 > form' ).forEach( function( form ) {
				var clone = form.cloneNode( true );
				clone.querySelectorAll( '.wpcf7-spinner' ).forEach( function( spinner ) { spinner.remove(); } );
				map_carry_form_state( form, clone );
				recreated.push( [ clone, form ] );
			});
		}
		else
		{
			internalRecreateNode( document.querySelector( 'form.wpcf7-form' ), true );
		}
	}
	catch ( e ) {
		console.debug( e );
	}

	const c = new CustomEvent("DOMContentLoaded", {
	});
	document.dispatchEvent(c);

	//a clone left uninitialized gets its original form back, which still holds what the visitor entered
	recreated.forEach( function( pair ) {
		try {
			if( !pair[ 0 ].wpcf7 && pair[ 0 ].parentNode )
			{
				var focus_back = pair[ 0 ].contains( document.activeElement );

				map_replace_quietly( pair[ 1 ], pair[ 0 ] );

				if( focus_back && focused && pair[ 1 ].contains( focused ) ) focused.focus( { preventScroll: true } );
			}
		}
		catch( e ) {
			console.debug( e );
		}
	});
}

//avia maps
function map_trigger_custom_patch_2()
{
	MapLogger.debug( MAP_SYS.maplog + 'map_trigger_custom_patch_2' );

	document.querySelectorAll( '.av_gmaps_confirm_link.av_text_confirm_link.av_text_confirm_link_visible' ).forEach( function( element ) {
		element.click();
	});

}

//octorate
function map_trigger_custom_patch_3()
{
	try {
		octorate.octobook.Widget.show();
	} catch ( e ) {
		setTimeout( map_trigger_custom_patch_3, 100 );
		console.debug( e );
	}
}

//paypal
function map_trigger_custom_patch_4()
{
	try {
		setInterval(function() {
			document.querySelectorAll( '.blockUI.blockOverlay' ).forEach(function( el ) {
				el.remove();
			});
		}, 500);

	} catch ( e ) {
		setTimeout( map_trigger_custom_patch_4, 100 );
		console.debug( e );
	}
}

window.gTagManagerConsentListeners = window.gTagManagerConsentListeners || [];

//Google consent mode early as possible initialization
if( typeof MAP !== 'undefined' && typeof MAP.setupConsentModeV2 !== 'undefined' )
{
	MAP.setupConsentModeV2();
}

//Microsoft consent mode early as possible initialization
if( typeof MAP !== 'undefined' && typeof MAP.setupMicrosoftConsentMode !== 'undefined' )
{
	MAP.setupMicrosoftConsentMode();
}

//Clarity consent mode early as possible initialization
if( typeof MAP !== 'undefined' && typeof MAP.setupClarityConsentMode !== 'undefined' )
{
	MAP.setupClarityConsentMode();
}


//GTM consent listener
if( typeof map_full_config !== 'undefined' &&
	map_full_config?.enable_cmode_v2 &&
	map_full_config?.cmode_v2_implementation_type === 'gtm' )
{
	(function() {

		var _retryCount   = 0;
		var _maxRetry     = 5;
		var _baseInterval = 200;

		var _retry = function() {

			if( _retryCount >= _maxRetry )
			{
				MapLogger.warn( MAP_SYS.maplog + 'GTM consent listener retry: max attempts reached' );
				return;
			}

			_retryCount++;

			var _listeners = window.gTagManagerConsentListeners;

			if( typeof _listeners === 'undefined' || _listeners.length === 0 )
			{
				if( typeof MAP !== 'undefined' &&
					typeof MAP.googleTagManagerConsentListener === 'function' )
				{
					// Register a listener.
					MAP.googleTagManagerConsentListener( function( consent ) {
						if( typeof gtag === 'function' )
						{
							gtag( 'consent', 'update', consent );
						}
					});

					// Also propagate current consent from cookie immediately.
					if( typeof MAP.exportGoogleConsentObjectFromCookie === 'function' )
					{
						var _initialConsent = MAP.exportGoogleConsentObjectFromCookie();
						if( _initialConsent && typeof gtag === 'function' )
						{
							gtag( 'consent', 'update', _initialConsent );
						}
					}

					MapLogger.debug( MAP_SYS.maplog + 'GTM consent listener retry: registered at attempt ' + _retryCount );
					return;
				}

				setTimeout( _retry, _baseInterval * Math.pow( 2, _retryCount - 1 ) );
				return;
			}

			// Listener already present - no action needed
			if( _listeners.length > 1 )
			{
				MapLogger.debug( MAP_SYS.maplog + 'GTM consent listener retry: ' + _listeners.length + ' listeners registered (bridge + GTM template?) - consent updates may appear duplicated in dataLayer' );
			}
			MapLogger.debug( MAP_SYS.maplog + 'GTM consent listener retry: listener already present, skipping' );
		};

		_retry();

	})();
}

// loading-priority report.
document.addEventListener( 'DOMContentLoaded', function () {
	try {
		if( window.map_gtm_pre_shield_detected !== true ) { return; }
		if( typeof map_ajax === 'undefined' || ! map_ajax || ! map_ajax.api_token ) { return; }

		var learning = ( typeof map_cookiebar_settings !== 'undefined' && map_cookiebar_settings && map_cookiebar_settings.scan_mode === 'learning_mode' ) ||
		               ( map_ajax.force_js_learning_mode == 1 );
		if( ! learning ) { return; }
		if( typeof map_cookiebar_settings !== 'undefined' && map_cookiebar_settings && map_cookiebar_settings.post_mode == 1 ) { return; }

		if( map_ajax.gtm_gateway_detection_disabled == 1 ) { return; }
		if( typeof MAP_Cookie === 'undefined' ) { return; }
		if( MAP_Cookie.read( 'map_gtm_gw_reported' ) === '1' ) { return; }
		MAP_Cookie.set( 'map_gtm_gw_reported', '1', 0.5 );

		var body = 'action=map_report_gtm_gateway&map_api_token=' + encodeURIComponent( map_ajax.api_token );

		var primary = function () {
			if( ! map_ajax.api_url ) { return Promise.reject(); }
			return fetch( map_ajax.api_url, {
				method  : 'POST',
				headers : { 'Content-Type': 'application/x-www-form-urlencoded' },
				body    : body
			} ).then( function ( resp ) {
				if( ! resp.ok ) { throw new Error( 'api ' + resp.status ); }
			} );
		};

		primary().catch( function () {
			if( ! map_ajax.ajax_url ) { return; }
			fetch( map_ajax.ajax_url, {
				method  : 'POST',
				headers : { 'Content-Type': 'application/x-www-form-urlencoded' },
				body    : body
			} ).catch( function () {} );
		} );
	} catch ( e ) {}
} );
