<?php

namespace Tests\Unit;

use App\Support\Capitalize;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CapitalizeTest extends TestCase
{
    #[DataProvider('names')]
    public function test_names(string $typed, string $saved): void
    {
        $this->assertSame($saved, Capitalize::name($typed));
        $this->assertSame($saved, Capitalize::name($saved), 'Saving again changes nothing.');
    }

    public static function names(): array
    {
        return array_map(null, [
            'juan', 'JUAN', 'jUAN', '  juan   carlos ', 'dela cruz', 'DELA CRUZ', 'de los santos', 'ma. teresa', 'peña-reyes', 'PEÑA', "o'neil", "D'ANGELO",
            'ñino', 'McDonald', 'mcDonald', 'DelaCruz', 'dela cruz jr.', 'DELA CRUZ III', 'santos iv', 'cj', 'AJ', 'jp', 'jo', 'J.P.', 'SY', '',
        ], [
            'Juan', 'Juan', 'Juan', 'Juan Carlos', 'Dela Cruz', 'Dela Cruz', 'De Los Santos', 'Ma. Teresa', 'Peña-Reyes', 'Peña', "O'Neil", "D'Angelo",
            'Ñino', 'McDonald', 'McDonald', 'DelaCruz', 'Dela Cruz Jr.', 'Dela Cruz III', 'Santos IV', 'CJ', 'AJ', 'JP', 'Jo', 'J.P.', 'Sy', '',
        ]);
    }

    #[DataProvider('words')]
    public function test_words(string $typed, string $saved): void
    {
        $this->assertSame($saved, Capitalize::words($typed));
        $this->assertSame($saved, Capitalize::words($saved), 'Saving again changes nothing.');
    }

    public static function words(): array
    {
        return array_map(null, [
            'mother', 'LEGAL GUARDIAN', 'balite, rodriguez, rizal, calabarzon', 'BALITE, Rodriguez, RIZAL, CALABARZON', ', rodriguez, rizal, ', 'region iv-a', 'REGION IV-A (CALABARZON)',
            'ncr', 'NCR', 'OFW', 'ofw', 'DRIVER', 'self-employed', "st. mary's academy", 'KidWatch Academy', 'university OF the philippines', '3rd street', 'brgy. san jose', 'UP Diliman', 'n/a', '',
        ], [
            'Mother', 'Legal Guardian', 'Balite, Rodriguez, Rizal, CALABARZON', 'Balite, Rodriguez, Rizal, CALABARZON', ', Rodriguez, Rizal, ', 'Region IV-A', 'Region IV-A (CALABARZON)',
            'NCR', 'NCR', 'OFW', 'OFW', 'Driver', 'Self-Employed', "St. Mary's Academy", 'KidWatch Academy', 'University of the Philippines', '3rd Street', 'Brgy. San Jose', 'UP Diliman', 'N/A', '',
        ]);
    }

    public function test_sentences_only_start_with_a_capital(): void
    {
        $this->assertSame('Shy at first. warms up later.', Capitalize::sentence(' shy at first. warms up later. '));
        $this->assertSame('Ñ', Capitalize::sentence('ñ'));
        $this->assertSame('', Capitalize::sentence(' '));
    }
}
