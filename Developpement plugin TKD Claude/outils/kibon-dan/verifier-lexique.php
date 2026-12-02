<?php
/** Vérifie que chaque technique et chaque mot des cartes a une traduction, et qu'aucune ne sert à rien. */
$d   = __DIR__ . '/../../claira-tkd-parcours/data/';
$js  = file_get_contents( $d . 'kibon-dan.js' );
$lex = file_get_contents( $d . 'kibon-lexique.js' );

$bloc = function ( $nom ) use ( $lex ) {
	$p = strpos( $lex, "\n  $nom: {" );
	preg_match_all( "/^    '([^']+)': '([^']+)'/mu", substr( $lex, $p, strpos( $lex, "\n  }", $p ) - $p ), $m );
	return array_combine( $m[1], $m[2] );
};
$mots       = $bloc( 'mots' );
$techniques = $bloc( 'techniques' );

$cartes = substr( $js, strpos( $js, 'cartes: {' ) );
preg_match_all( "/'([^']+)'/u", $cartes, $m );
$vues = array( 'TCHOUMBI SEUGUI' => 1, 'KYORUGUI TCHOUMBI SEUGUI' => 1 );
foreach ( $m[1] as $c ) {
	foreach ( explode( '|', $c ) as $e ) {
		if ( '(' !== $e[0] ) {
			$vues[ $e ] = 1;
		}
	}
}
$pb = 0;
foreach ( array_diff_key( $vues, $techniques ) as $t => $x ) { echo "technique sans traduction : $t\n"; $pb++; }
foreach ( array_diff_key( $techniques, $vues ) as $t => $x ) { echo "technique absente des cartes : $t\n"; $pb++; }

// Découpage comme dans kibon-dan.js : la plus longue expression d'abord.
$servis = array();
foreach ( $vues as $t => $x ) {
	$r = explode( ' ', str_replace( ' (SUITE)', '', $t ) );
	while ( $r ) {
		for ( $n = count( $r ); $n > 0; $n-- ) {
			$e = implode( ' ', array_slice( $r, 0, $n ) );
			if ( isset( $mots[ $e ] ) ) { $servis[ $e ] = 1; break; }
		}
		if ( ! $n ) { echo "mot sans traduction : {$r[0]} ($t)\n"; $pb++; $n = 1; }
		$r = array_slice( $r, $n );
	}
}
foreach ( array_diff_key( $mots, $servis ) as $e => $x ) { echo "mot inutile : $e\n"; $pb++; }
echo count( $vues ) . ' techniques, ' . count( $mots ) . " mots, $pb problème(s)\n";
exit( $pb ? 1 : 0 );
