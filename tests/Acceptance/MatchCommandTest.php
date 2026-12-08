<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Acceptance;

use PHPUnit\Framework\TestCase;

final class MatchCommandTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../Fixtures';

    public function testItMatchesEachActivePrivateProductAgainstThePublicFileAndWritesOneLinePerProduct(): void
    {
        // The real fixture rows, run through bin/match with the shipped configuration. No rival stores are configured,
        // so each private product is compared with every public store in the input, in the order they first appear.
        [$exitCode, $output, $summary] = self::runMatch(self::FIXTURES . '/private_products.csv', self::FIXTURES . '/public_products.csv');

        self::assertSame(0, $exitCode, $summary);
        self::assertSame([
            // Moab 3 GTX in 47: the rival store only deducted the shared EAN, and the titles share 2 words out of 13,
            // so size 47 is only a suggestion. Sizes 41.5 and 46.5 conflict on the variant and are dropped.
            '5527b8b0' => [
                'connections' => [],
                'suggestions' => ['28349/165705/165705-45'],
                'rivalStoresWithoutCandidates' => ['28843', '28510'],
                'rivalStoresWithOnlyNonMatches' => [],
            ],
            // Baouw purée: the same explicit EAN in three stores, the one with broken text included.
            '9fef62f5' => [
                'connections' => ['28349/108232/', '28510/851886/', '28843/2207843/'],
                'suggestions' => [],
                'rivalStoresWithoutCandidates' => [],
                'rivalStoresWithOnlyNonMatches' => [],
            ],
            // The three Michelin tyres: their public products are inactive, so no candidate anywhere.
            'ab21ef04' => self::noCandidate(),
            'fc4b7cd6' => self::noCandidate(),
            '7142efc7' => self::noCandidate(),
            // Harbinger gloves in XL: both public gloves conflict on the GTIN and on the size.
            '8649060b' => [
                'connections' => [],
                'suggestions' => [],
                'rivalStoresWithoutCandidates' => ['28349', '28510'],
                'rivalStoresWithOnlyNonMatches' => ['28843'],
            ],
            // SELECT shorts: a GTIN padded from the reference, and no SELECT product in any rival store.
            'ec7cacf7' => self::noCandidate(),
            // The CloudRunner is inactive, so it has no line.
        ], $output);
        self::assertStringContainsString('private products matched: 7', $summary);
        // Only public products that share a GTIN or a brand with the private catalogue are indexed: the four Merrell
        // shoes, the three Baouw purées and the two Harbinger gloves, not the two Buff neck warmers.
        self::assertStringContainsString('public products indexed: 9', $summary);
        self::assertStringContainsString('rows set aside: 0', $summary);
        self::assertStringContainsString('candidates decided: 8', $summary);
    }

    public function testAFileThatCannotBeOpenedStopsTheRunWithOneLineOfExplanation(): void
    {
        // Made up: a private file that does not exist. The run must fail with a message, not a PHP stack trace.
        [$exitCode, $output, $errors] = self::runMatch(self::FIXTURES . '/no_such_file.csv', self::FIXTURES . '/public_products.csv');

        self::assertSame(1, $exitCode);
        self::assertSame([], $output);
        self::assertSame("bin/match: Cannot open " . self::FIXTURES . "/no_such_file.csv.\n", $errors);
    }

    /**
     * @return array{connections: list<string>, suggestions: list<string>, rivalStoresWithoutCandidates: list<string>, rivalStoresWithOnlyNonMatches: list<string>}
     */
    private static function noCandidate(): array
    {
        return [
            'connections' => [],
            'suggestions' => [],
            'rivalStoresWithoutCandidates' => ['28349', '28843', '28510'],
            'rivalStoresWithOnlyNonMatches' => [],
        ];
    }

    /**
     * Runs bin/match and reads each line of its output down to the public identities, sorted, by private code.
     *
     * @return array{int, array<string, array<string, list<string>>>, string}
     */
    private static function runMatch(string $privateFile, string $publicFile): array
    {
        $process = proc_open(
            [PHP_BINARY, __DIR__ . '/../../bin/match', $privateFile, $publicFile],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        self::assertIsResource($process);
        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        $output = [];
        foreach (array_filter(explode("\n", $stdout)) as $line) {
            /** @var array{private: array{code: string}, connections: list<array{public: array{storeId: string, code: string, subCode: string}}>, suggestions: list<array{public: array{storeId: string, code: string, subCode: string}}>, rivalStoresWithoutCandidates: list<string>, rivalStoresWithOnlyNonMatches: list<string>} $outcome */
            $outcome = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            $output[$outcome['private']['code']] = [
                'connections' => self::publicIdentities($outcome['connections']),
                'suggestions' => self::publicIdentities($outcome['suggestions']),
                'rivalStoresWithoutCandidates' => $outcome['rivalStoresWithoutCandidates'],
                'rivalStoresWithOnlyNonMatches' => $outcome['rivalStoresWithOnlyNonMatches'],
            ];
        }

        return [$exitCode, $output, $stderr];
    }

    /**
     * @param list<array{public: array{storeId: string, code: string, subCode: string}}> $matches
     *
     * @return list<string>
     */
    private static function publicIdentities(array $matches): array
    {
        $identities = array_map(static fn (array $match): string => implode('/', $match['public']), $matches);
        sort($identities);

        return $identities;
    }
}
