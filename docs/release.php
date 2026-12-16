<?php
/**
 * Build the theme ZIP and publish it as a GitHub release
 *
 * composer zip       Builds build/twee-{version}.zip from the theme/ directory, with the uncommitted changes
 * composer release   Builds the ZIP and publishes release {version}. GitHub writes the notes from the commits
 */

chdir(dirname(__DIR__));


/**
 * Stop with a message
 *
 * @param string $message
 */
function release_fail(string $message): void
{
	fwrite(STDERR, $message . PHP_EOL);
	exit(1);
}


/**
 * Run a command and stop when it fails
 *
 * @param string $command
 *
 * @return string Output
 */
function release_run(string $command): string
{
	exec($command . ' 2>&1', $output, $code);

	if ($code !== 0) {
		release_fail("Failed: $command\n" . implode(PHP_EOL, $output));
	}

	return trim(implode("\n", $output));
}


// The theme header holds the version, and the release tag is the same number
preg_match('/^Version:\s*(\S+)/m', (string) file_get_contents('theme/style.css'), $header);
$version = $header[1] ?? '';

if (!$version) {
	release_fail('theme/style.css has no Version header.');
}

$zip = "build/twee-$version.zip";
$publish = ($argv[1] ?? '') === 'publish';

// The ZIP and the tag come from HEAD, so it must hold every change and already be on GitHub
if ($publish) {
	// The library headers, the README title and the guide page must show the same version
	$stale = [];

	foreach (array_merge(glob('theme/includes/*/*.php'), ['README.md', 'index.html']) as $file) {
		if (preg_match('/(?:@version\s+|^# Twee\s+|class="version">v)([^\s<]+)/m', (string) file_get_contents($file), $match) and $match[1] !== $version) {
			$stale[] = $file;
		}
	}

	if ($stale) {
		release_fail("Set version $version in:\n" . implode(PHP_EOL, $stale));
	}

	exec('gh --version 2>&1', $output, $code);

	if ($code !== 0) {
		release_fail('Install the GitHub CLI from https://cli.github.com and run "gh auth login".');
	}

	if (release_run('git status --porcelain') !== '') {
		release_fail('Commit the changes first.');
	}

	release_run('git fetch --quiet --tags origin');

	if (release_run('git branch -r --contains HEAD') === '') {
		release_fail('Push HEAD first.');
	}

	if (release_run('git tag --list ' . $version) !== '') {
		release_fail("Release $version already exists. Change the Version header in theme/style.css first.");
	}
}

if (!is_dir('build')) {
	mkdir('build');
}

// A local build takes the uncommitted changes of the tracked files too. "git stash create" makes a commit of them and does not change the files.
$tree = $publish ? 'HEAD' : (release_run('git stash create') ?: 'HEAD');

// The prefix makes WordPress install the theme in the twee folder
release_run("git archive --format=zip --prefix=twee/ -o $zip $tree:theme");
echo "Built $zip from " . ($tree === 'HEAD' ? 'HEAD' : 'the working tree') . '.' . PHP_EOL;

if ($publish) {
	echo release_run(sprintf('gh release create %s %s --title "Version %s" --target %s --generate-notes --latest', $version, $zip, $version, release_run('git rev-parse HEAD'))) . PHP_EOL;
}
