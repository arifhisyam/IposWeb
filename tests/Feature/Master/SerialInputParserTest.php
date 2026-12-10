<?php

namespace Tests\Feature\Master;

use App\Support\SerialInputParser;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SerialInputParserTest extends TestCase
{
    /**
     * @return list<string>
     */
    private function errorsOf(string $input, string $field = 'serials'): array
    {
        try {
            SerialInputParser::parse($input, $field);
        } catch (ValidationException $e) {
            return $e->errors()[$field] ?? [];
        }

        $this->fail('Input seharusnya ditolak.');
    }

    public function test_parses_lines_commas_semicolons_and_tabs(): void
    {
        $result = SerialInputParser::parse("SN001\nSN002, SN003;SN004\tSN005\r\nSN006");

        $this->assertSame(['SN001', 'SN002', 'SN003', 'SN004', 'SN005', 'SN006'], $result);
    }

    public function test_trims_and_skips_blank_lines(): void
    {
        $this->assertSame(['A1', 'B2'], SerialInputParser::parse("\n  A1  \n\n,, B2 \n"));
        $this->assertSame([], SerialInputParser::parse('   '));
    }

    public function test_accepts_array_input(): void
    {
        $this->assertSame(['A1', 'A2', 'A3'], SerialInputParser::parse(['A1', "A2\nA3"]));
    }

    public function test_expands_range_and_keeps_leading_zeros(): void
    {
        $this->assertSame(
            ['SN001', 'SN002', 'SN003', 'SN004', 'SN005'],
            SerialInputParser::parse('SN001-SN005'),
        );
    }

    public function test_range_may_grow_beyond_its_padding(): void
    {
        $this->assertSame(
            ['SN998', 'SN999', 'SN1000', 'SN1001'],
            SerialInputParser::parse('SN998-SN1001'),
        );
    }

    public function test_range_prefix_is_matched_case_insensitively(): void
    {
        $this->assertSame(['SN01', 'SN02'], SerialInputParser::parse('SN01-sn02'));
    }

    public function test_range_keeps_order_among_other_entries(): void
    {
        $this->assertSame(
            ['A1', 'SN001', 'SN002', 'SN003', 'B2'],
            SerialInputParser::parse("A1\nSN001-SN003\nB2"),
        );
    }

    public function test_hyphenated_text_without_same_prefix_is_a_single_serial(): void
    {
        $this->assertSame(['123-456'], SerialInputParser::parse('123-456'));
        $this->assertSame(['SN-001'], SerialInputParser::parse('SN-001'));
        $this->assertSame(['SN001-AB005'], SerialInputParser::parse('SN001-AB005'));
    }

    public function test_rejects_reversed_range(): void
    {
        $errors = $this->errorsOf('SN010-SN001');

        $this->assertStringContainsString('angka awal lebih besar', $errors[0]);
    }

    public function test_rejects_range_over_limit(): void
    {
        $errors = $this->errorsOf('SN0001-SN2000');

        $this->assertStringContainsString('melebihi batas 1.000', $errors[0]);
    }

    public function test_rejects_total_over_limit(): void
    {
        $input = "A0001-A1000\nB0001-B1000\nC0001-C1000\nD0001-D1000\nE0001-E1000\nF0001-F1000";

        $this->assertStringContainsString('melebihi batas 5.000', $this->errorsOf($input)[0]);
    }

    public function test_rejects_duplicates_ignoring_case(): void
    {
        $errors = $this->errorsOf("SN001\nsn001\nSN002");

        $this->assertCount(1, $errors);
        $this->assertStringContainsString('dobel', $errors[0]);
        $this->assertStringContainsString('sn001', $errors[0]);
    }

    public function test_rejects_duplicate_caused_by_range_overlap(): void
    {
        $errors = $this->errorsOf("SN001-SN003\nSN002");

        $this->assertStringContainsString('SN002', $errors[0]);
    }

    public function test_rejects_invalid_characters(): void
    {
        $errors = $this->errorsOf("SN#1\nOK1");

        $this->assertStringContainsString('SN#1', $errors[0]);
        $this->assertStringNotContainsString('OK1', $errors[0]);
    }

    public function test_space_inside_a_serial_is_rejected_with_a_hint(): void
    {
        $errors = $this->errorsOf('SN001 SN002');

        $this->assertCount(2, $errors);
        $this->assertStringContainsString('bukan spasi', $errors[1]);
    }

    public function test_rejects_serial_longer_than_limit(): void
    {
        $this->assertStringContainsString('tidak valid', $this->errorsOf(str_repeat('A', 121))[0]);
        $this->assertSame([str_repeat('A', 120)], SerialInputParser::parse(str_repeat('A', 120)));
    }

    public function test_error_is_keyed_by_the_given_field(): void
    {
        $errors = $this->errorsOf('SN 1', 'lines.0.serial_text');

        $this->assertNotEmpty($errors);
    }

    public function test_explicit_range_with_hyphenated_prefix(): void
    {
        $this->assertSame(
            ['SN-001', 'SN-002', 'SN-003'],
            SerialInputParser::expandRange('SN-001', 'SN-003'),
        );
    }

    public function test_explicit_range_with_empty_prefix(): void
    {
        $this->assertSame(['001', '002', '003'], SerialInputParser::expandRange('001', '003'));
    }

    public function test_explicit_range_rejects_different_prefix_or_missing_number(): void
    {
        foreach ([['SN001', 'AB003'], ['SN', 'SN003'], ['SN010', 'SN001']] as [$from, $to]) {
            try {
                SerialInputParser::expandRange($from, $to);
                $this->fail("Rentang {$from} sampai {$to} seharusnya ditolak.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('serials', $e->errors());
            }
        }
    }
}