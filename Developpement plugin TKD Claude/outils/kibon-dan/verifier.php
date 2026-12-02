<?php
/**
 * Compare data/kibon-dan.js au tableau « Kibon » de la FFTDA.
 * php verifier.php <tableau.txt> [kibon-dan.js]
 * (tableau.txt : pdftotext -enc UTF-8 -layout KIBON_2022.pdf tableau.txt)
 */
$js = file_get_contents( $argv[2] ?? __DIR__ . '/../../claira-tkd-parcours/data/kibon-dan.js' );
$t  = file_get_contents( $argv[1] );

/** Texte réduit à ses lettres, coquilles et variantes harmonisées (des deux côtés). */
function forme( $s ) {
	$s = preg_replace( '/\([^)]*\)/u', '', $s );
	$s = preg_replace( '/[^A-Z]/', '', $s );
	return strtr( $s, array(
		'MOMTOMG'     => 'MOMTONG',
		'MONTONG'     => 'MOMTONG',
		'PJYOJOK'     => 'PYOJOK',
		'PYOJEUK'     => 'PYOJOK',
		'SONALARE'    => 'SONNALARE',
		'KOASEUGID'   => 'KOASEUGUID',
		'FOURYEU'     => 'FOULYEU',
		'HAKTARI'     => 'HAKDARI',
		'BATANSON'    => 'BATANGSON',
		'KKOKI'       => 'KOKKI',
		'KAWI'        => 'KAOUI',
		'NOULLO'      => 'NOULO',
		'DANKYEU'     => 'DANGKYEU',
		'TCHILEUGUI'  => 'TCHIREUGUI',
		'NERYOCHIGUI' => 'NELYEUTCHIGUI',
		'DWITBAL'     => 'DWITTBAL',
		'KEUMGANM'    => 'KEUMGANGM',
		'MONDOLYEU'   => 'MOMDOLYEU',
	) );
}

// Tableau : « 1) ... » à « 8) ... », Dan par Dan, groupes dans l'ordre s, m, i.
$t = preg_replace( array( '/^\s*\d+\s*$/mu', '/^.*F.d.ration Fran.aise.*$/mu', '/^.*Encha.nements.*$/mu', '/^.*Module A.*$/mu' ), '', $t );
$t = str_replace( "\f", '', $t );

$blocs  = array_slice( preg_split( '/(?<![0-9])[1-8]\)\s/', $t ), 1 );
$ecarts = 0;
$n      = 0;
foreach ( range( 1, 5 ) as $dan ) {
	$debut = strpos( $js, "\n    $dan: {" );
	foreach ( array( 's', 'm', 'i' ) as $g ) {
		$p = strpos( $js, "\n      $g: [", $debut );
		preg_match_all( "/'([^']+)'/", substr( $js, $p, strpos( $js, ']', $p ) - $p ), $m );
		if ( 8 !== count( $m[1] ) ) {
			echo "!! $dan$g : " . count( $m[1] ) . " cartes\n";
			$ecarts++;
		}
		foreach ( $m[1] as $k => $carte ) {
			$a = forme( $carte );
			$b = preg_replace( '/^(KYORUGUITCHOUMBISEUGUI|TCHOUMBI)/', '', forme( $blocs[ $n++ ] ?? '' ) );
			if ( $a !== $b ) {
				$ecarts++;
				echo "$dan$g" . ( $k + 1 ) . "\n   carte   $a\n   tableau $b\n";
			}
		}
	}
}
echo "$n cartes, " . count( $blocs ) . " lignes au tableau, $ecarts écart(s)\n";
