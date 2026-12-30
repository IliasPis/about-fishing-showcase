<?php

declare(strict_types=1);

namespace Sale_Keeper\Tests;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sale_Keeper\Decision;
use Sale_Keeper\Offer;
use Sale_Keeper\Policy;

final class PolicyTest extends TestCase
{
    private const NOW = '2027-03-10 12:00';

    /** @return iterable<string, array{Offer, Offer, Decision}> */
    public static function updates(): iterable
    {
        $shop = self::offer('20.00', '14.90', from: '2027-03-01', to: '2027-03-31');

        yield 'nothing changes' => [$shop, $shop, Decision::Accept];
        yield 'another regular price' => [
            $shop, self::offer('22.50', '14.90', '2027-03-01', '2027-03-31'), Decision::Accept,
        ];
        yield 'the same prices, written differently' => [
            $shop, self::offer('20', '14.9', '2027-03-01', '2027-03-31'), Decision::Accept,
        ];
        yield 'another sale price' => [
            $shop, self::offer('20.00', '16.00', '2027-03-01', '2027-03-31'), Decision::Keep_Sale,
        ];
        yield 'no sale price' => [$shop, self::offer('20.00', ''), Decision::Keep_Sale];
        yield 'another end' => [
            $shop, self::offer('20.00', '14.90', '2027-03-01', '2027-03-12'), Decision::Keep_Sale,
        ];
        yield 'no end' => [$shop, self::offer('20.00', '14.90', '2027-03-01'), Decision::Keep_Sale];

        yield 'a beginning that has passed disappears' => [
            $shop, self::offer('20.00', '14.90', to: '2027-03-31'), Decision::Accept,
        ];
        yield 'a sale that begins tomorrow would begin now' => [
            self::offer('20.00', '14.90', from: '2027-03-11'), self::offer('20.00', '14.90'), Decision::Keep_Sale,
        ];

        yield 'the regular price falls to the sale price' => [
            $shop, self::offer('14.90', '14.90', '2027-03-01', '2027-03-31'), Decision::End_Sale,
        ];
        yield 'the regular price falls below the sale price' => [
            $shop, self::offer('9.90', '14.90', '2027-03-01', '2027-03-31'), Decision::End_Sale,
        ];
        yield 'the regular price disappears' => [$shop, self::offer('', '14.90'), Decision::End_Sale];

        yield 'the sale has ended' => [
            self::offer('20.00', '14.90', to: '2027-03-10 11:59'), self::offer('20.00', '16.00'), Decision::Release,
        ];
        yield 'there was no sale' => [
            self::offer('20.00', ''), self::offer('20.00', '16.00'), Decision::Release,
        ];
        yield 'a sale for nothing is a sale as well' => [
            self::offer('20.00', '0'), self::offer('20.00', ''), Decision::Keep_Sale,
        ];
    }

    #[Test]
    #[DataProvider('updates')]
    public function the_decision_follows_from_both_offers(Offer $shop, Offer $update, Decision $decision): void
    {
        self::assertSame($decision, Policy::decide($shop, $update, new DateTimeImmutable(self::NOW)));
    }

    private static function offer(string $regular, string $sale, ?string $from = null, ?string $to = null): Offer
    {
        $date = static fn (?string $text): ?DateTimeImmutable => $text === null ? null : new DateTimeImmutable($text);

        return new Offer($regular, $sale, $date($from), $date($to));
    }
}
