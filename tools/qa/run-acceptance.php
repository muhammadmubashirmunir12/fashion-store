<?php
/**
 * Final acceptance runner.
 *
 * Preparation always runs. Integrated rows are not executed, and they are
 * not started unless the integrator's release SHA matches this worktree.
 * This file does not package, deploy, or open ports 8080, 8081, or 8082.
 *
 * Run from the repository root:
 * php tools/qa/run-acceptance.php
 *
 * @package FashionStoreQA
 */

if ( 'cli' !== php_sapi_name() ) {
	exit;
}

$root  = dirname( __DIR__, 2 );
$cases = require __DIR__ . '/acceptance-catalog.php';
$failed = 0;

/**
 * @param bool   $condition Result.
 * @param string $message   Label.
 * @return void
 */
function qa_accept( $condition, $message ) {
	global $failed;
	if ( $condition ) {
		echo "OK  {$message}\n";
		return;
	}
	$failed++;
	fwrite( STDERR, "FAIL {$message}\n" );
}

/**
 * Read branch and SHA without changing Git configuration.
 *
 * @param string $root Worktree root.
 * @return array{branch:string,sha:string}
 */
function qa_accept_git_state( $root ) {
	$gitdir = $root . DIRECTORY_SEPARATOR . '.git';
	if ( is_file( $gitdir ) ) {
		$pointer = trim( (string) file_get_contents( $gitdir ) );
		if ( 0 === strpos( $pointer, 'gitdir:' ) ) {
			$gitdir = trim( substr( $pointer, 7 ) );
			if ( ! preg_match( '#^([A-Za-z]:[\\\\/]|/)#', $gitdir ) ) {
				$gitdir = $root . '/' . $gitdir;
			}
		}
	}

	$state = array(
		'branch' => '',
		'sha'    => '',
	);
	$head_file = rtrim( $gitdir, '/\\' ) . '/HEAD';
	if ( ! is_file( $head_file ) ) {
		return $state;
	}

	$head_text = trim( (string) file_get_contents( $head_file ) );
	if ( 1 === preg_match( '/^[0-9a-f]{40}$/', $head_text ) ) {
		$state['sha']    = $head_text;
		$state['branch'] = 'DETACHED';
		return $state;
	}
	if ( 0 !== strpos( $head_text, 'ref:' ) ) {
		return $state;
	}

	$ref = trim( substr( $head_text, 4 ) );
	$state['branch'] = preg_replace( '#^refs/heads/#', '', $ref );
	$ref_file = rtrim( $gitdir, '/\\' ) . '/' . $ref;
	if ( ! is_file( $ref_file ) ) {
		$common_file = rtrim( $gitdir, '/\\' ) . '/commondir';
		$common = is_file( $common_file ) ? trim( (string) file_get_contents( $common_file ) ) : '';
		if ( '' !== $common ) {
			if ( ! preg_match( '#^([A-Za-z]:[\\\\/]|/)#', $common ) ) {
				$common = rtrim( $gitdir, '/\\' ) . '/' . $common;
			}
			$ref_file = rtrim( $common, '/\\' ) . '/' . $ref;
		}
	}
	if ( is_file( $ref_file ) ) {
		$state['sha'] = trim( (string) file_get_contents( $ref_file ) );
	}

	return $state;
}

/**
 * @param string $command Command.
 * @return int
 */
function qa_accept_run( $command ) {
	$exit = 0;
	passthru( $command, $exit );
	return (int) $exit;
}

$required = array(
	'previous-defects',
	'cf1',
	'cf2',
	'cf3',
	'cf4',
	'cf5',
	'cf6',
	'sku-search',
	'quick-preview',
	'gallery',
	'complete-the-look',
	'shop-by-occasion',
	'shop-by-colour',
	'lookbooks',
	'gifting',
	'guest-cod',
	'registered-cod',
	'stock',
	'isolation',
	'mobile-360',
	'mobile-390',
	'security',
	'backup',
	'php84',
	'performance',
	'accessibility',
);

$covered = array();
$ids     = array();
foreach ( $cases as $case ) {
	qa_accept( ! isset( $ids[ $case['id'] ] ), 'unique case ' . $case['id'] );
	$ids[ $case['id'] ] = true;
	foreach ( $case['groups'] as $group ) {
		$covered[ $group ] = true;
	}
}
foreach ( $required as $group ) {
	qa_accept( isset( $covered[ $group ] ), 'coverage includes ' . $group );
}

echo 'INFO cases ' . count( $cases ) . PHP_EOL;
$counts = array( 'pure' => 0, 'static' => 0, 'integrated' => 0, 'blocked' => 0 );
foreach ( $cases as $case ) {
	if ( isset( $counts[ $case['execution'] ] ) ) {
		$counts[ $case['execution'] ]++;
	}
	$status = 'NOT RUN';
	if ( 'blocked' === $case['execution'] ) {
		$status = 'BLOCKED';
	}
	echo 'CASE ' . $case['id'] . ' ' . $status . ' ' . $case['execution'] . PHP_EOL;
	if ( '' !== $case['gap'] ) {
		echo 'GAP  ' . $case['id'] . ' ' . $case['gap'] . PHP_EOL;
	}
}
echo 'INFO execution pure ' . $counts['pure'] . ' static ' . $counts['static'] . ' integrated ' . $counts['integrated'] . ' blocked ' . $counts['blocked'] . PHP_EOL;

$git_state = qa_accept_git_state( $root );
$branch    = $git_state['branch'];
$head      = $git_state['sha'];
$top       = $root;

$normal_top = strtolower( str_replace( '\\', '/', $root ) );
qa_accept( false === strpos( $normal_top, '/agent-a' ) && false === strpos( $normal_top, '/agent-b' ) && false === strpos( $normal_top, '/agent-d' ) && false === strpos( $normal_top, '/agent-e' ), 'runner is not in another agent worktree' );
qa_accept( false !== strpos( $normal_top, '/agent-c' ), 'runner is in the release worktree' );
echo 'INFO worktree ' . $top . PHP_EOL;
echo 'INFO branch ' . $branch . PHP_EOL;
echo 'INFO head ' . $head . PHP_EOL;

$sha = getenv( 'FS_RELEASE_SHA' );
$sha = is_string( $sha ) ? strtolower( trim( $sha ) ) : '';
if ( '' === $sha ) {
	echo "INFO INTEGRATED ACCEPTANCE WITHHELD. No release SHA was supplied.\n";
} elseif ( ! preg_match( '/^[0-9a-f]{40}$/', $sha ) || $sha !== strtolower( $head ) ) {
	qa_accept( false, 'supplied release SHA matches this worktree HEAD' );
	echo "INFO INTEGRATED ACCEPTANCE WITHHELD. The supplied SHA does not match HEAD {$head}.\n";
} else {
	echo "INFO release SHA matches HEAD. Integrated rows remain NOT RUN until FS_RUN_INTEGRATED=1 on fashion_store_agent_c.\n";
	if ( '1' === getenv( 'FS_RUN_INTEGRATED' ) ) {
		$url = getenv( 'FS_ACCEPT_URL' );
		$db  = getenv( 'FS_ACCEPT_DATABASE' );
		$url = is_string( $url ) ? $url : '';
		$db  = is_string( $db ) ? $db : '';
		$forbidden_url = false !== strpos( $url, ':8080' ) || false !== strpos( $url, ':8081' ) || false !== strpos( $url, ':8082' );
		qa_accept( ! $forbidden_url, 'acceptance URL is not port 8080, 8081, or 8082' );
		qa_accept( 'fashion_store_agent_c' === $db, 'acceptance database is fashion_store_agent_c' );
		echo "INFO integrated browser journeys are listed above and were not clicked by this command.\n";
	}
}

$php = PHP_BINARY;
$scripts = array(
	$root . '/tools/qa/regression-locks.php',
	$root . '/tools/qa/edge-checks.php',
	$root . '/tools/qa/static-gate.php',
	$root . '/tools/check-theme.php',
	$root . '/wp-content/plugins/fashion-store-catalogue/tools/check-catalogue.php',
	$root . '/wp-content/plugins/fs-checkout/tests/run-pure-tests.php',
	$root . '/wp-content/plugins/fs-operations/tests/run-pure-tests.php',
);
foreach ( $scripts as $script ) {
	echo 'RUN ' . str_replace( '\\', '/', substr( $script, strlen( $root ) + 1 ) ) . PHP_EOL;
	$code = qa_accept_run( escapeshellarg( $php ) . ' ' . escapeshellarg( $script ) );
	qa_accept( 0 === $code, 'exit 0 from ' . basename( $script ) );
}

echo 'INFO PHP ' . PHP_VERSION . PHP_EOL;
echo "INFO preparation does not mark an integrated case PASS.\n";

if ( $failed > 0 ) {
	fwrite( STDERR, $failed . " acceptance preparation checks failed\n" );
	exit( 1 );
}

echo "Acceptance preparation passed. Integrated acceptance is withheld.\n";
exit( 0 );
