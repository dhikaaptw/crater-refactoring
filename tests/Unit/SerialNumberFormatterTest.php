<?php

namespace Tests\Unit;

use Crater\Services\SerialNumberFormatter;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;

/*
 * TEST PEMBANDING SEBELUM DAN SESUDAH (bahan tugas poin 4).
 * Jalankan: sh refactoring-code/run-tests.sh
 * Script menjalankan test yang sama dua kali dengan implementasi yang berbeda.
 *
 * Kelompok test:
 * - formats(): contoh output nomor, padding, tanggal, delimiter, dan format kosong.
 * - customerPrefixes(): fallback prefix, termasuk perbedaan null dan string kosong.
 * - error tanpa panjang CUSTOMER_SEQUENCE: mencatat error yang sudah ada sebelumnya.
 * - public_number_generation: alur getNextNumber() dengan request format;
 *   penghitung urutan diganti test double, jadi tidak menguji query database.
 * - parser: urutan, nilai, duplikat, dan placeholder tidak dikenal.
 * - randomWidths(): panjang dan karakter nilai acak, bukan angka acak yang sama.
 *
 * Batas validasi: belum menguji integrasi database dan belum menjalankan demo UI.
 */
class SerialNumberFormatterTest extends TestCase
{
    /** @dataProvider formats */
    public function test_formats_existing_serial_number_patterns($format, $expected)
    {
        $formatter = new SerialNumberFormatter();
        $formatter->nextSequenceNumber = 42;
        $formatter->nextCustomerSequenceNumber = 7;

        $this->assertSame($expected, $this->generate($formatter, $format));
    }

    public function formats(): array
    {
        return [
            'invoice' => ['{{SERIES:INV}}{{DELIMITER:-}}{{SEQUENCE:5}}', 'INV-00042'],
            'default sequence width' => ['{{SEQUENCE}}', '000042'],
            'zero width uses legacy default' => ['{{SEQUENCE:0}}', '000042'],
            'padding never truncates' => ['{{SEQUENCE:1}}', '42'],
            'customer fallback' => ['{{CUSTOMER_SERIES}}{{CUSTOMER_SEQUENCE:4}}', 'CST0007'],
            'unknown placeholders ignored' => ['{{UNKNOWN:abc}}{{SEQUENCE:2}}', '42'],
            'literal text ignored' => ['INV-{{SEQUENCE:3}}-suffix', '042'],
            'no placeholders' => ['literal', ''],
            'empty format' => ['', ''],
            'delimiter' => ['{{DELIMITER:/}}{{DELIMITER:_}}', '/_'],
            'empty series' => ['{{SERIES}}', ''],
            'repeated placeholders' => ['{{SEQUENCE:2}}{{SEQUENCE:3}}', '42042'],
            'default date' => ['{{DATE_FORMAT}}', date('Y')],
            'custom date' => ['{{DATE_FORMAT:Ymd}}', date('Ymd')],
        ];
    }

    /** @dataProvider customerPrefixes */
    public function test_customer_prefix_fallbacks($prefix, $expected)
    {
        $formatter = new SerialNumberFormatter();
        $customer = new ReflectionProperty($formatter, 'customer');
        $customer->setAccessible(true);
        $customer->setValue($formatter, (object) ['prefix' => $prefix]);

        $this->assertSame($expected, $this->generate($formatter, '{{CUSTOMER_SERIES}}'));
    }

    public function customerPrefixes(): array
    {
        return [['ACME', 'ACME'], [null, 'CST'], ['', '']];
    }

    public function test_customer_sequence_without_width_preserves_existing_error()
    {
        $formatter = new SerialNumberFormatter();
        $formatter->nextCustomerSequenceNumber = 7;
        $this->expectException(\TypeError::class);

        $this->generate($formatter, '{{CUSTOMER_SEQUENCE}}');
    }

    public function test_public_number_generation_uses_request_format_and_initializes_sequences()
    {
        $originalContainer = \Illuminate\Container\Container::getInstance();
        $container = new \Illuminate\Container\Container();
        $container->instance('request', \Illuminate\Http\Request::create('/', 'GET', [
            'format' => '{{SERIES:INV}}{{DELIMITER:-}}{{SEQUENCE:4}}{{DELIMITER:/}}{{CUSTOMER_SEQUENCE:2}}',
        ]));
        \Illuminate\Container\Container::setInstance($container);

        try {
            $formatter = new class extends SerialNumberFormatter {
                public $sequenceCalls = 0;
                public $customerSequenceCalls = 0;

                public function setNextSequenceNumber()
                {
                    $this->sequenceCalls++;
                    $this->nextSequenceNumber = 42;

                    return $this;
                }

                public function setNextCustomerSequenceNumber()
                {
                    $this->customerSequenceCalls++;
                    $this->nextCustomerSequenceNumber = 7;

                    return $this;
                }
            };
            $formatter->setModel(\Crater\Models\Invoice::class)->setCompany(1);

            $this->assertSame('INV-0042/07', $formatter->getNextNumber());
            $this->assertSame('INV-0042/07', $formatter->getNextNumber());
            $this->assertSame(1, $formatter->sequenceCalls);
            $this->assertSame(1, $formatter->customerSequenceCalls);
        } finally {
            \Illuminate\Container\Container::setInstance($originalContainer);
        }
    }

    public function test_parser_preserves_order_values_and_duplicates()
    {
        $this->assertSame([
            ['name' => 'SERIES', 'value' => 'INV'],
            ['name' => 'DELIMITER', 'value' => '-'],
            ['name' => 'SEQUENCE', 'value' => ''],
            ['name' => 'SERIES', 'value' => 'INV'],
        ], SerialNumberFormatter::getPlaceholders(
            '{{SERIES:INV}}{{UNKNOWN:x}}{{DELIMITER:-}}{{SEQUENCE}}{{SERIES:INV}}'
        )->all());
    }

    /** @dataProvider randomWidths */
    public function test_random_sequence_is_hexadecimal_with_requested_length($format, $width)
    {
        $value = $this->generate(new SerialNumberFormatter(), $format);

        $this->assertSame($width, strlen($value));
        $this->assertMatchesRegularExpression('/^[a-f0-9]+$/', $value);
    }

    public function randomWidths(): array
    {
        return [['{{RANDOM_SEQUENCE}}', 6], ['{{RANDOM_SEQUENCE:4}}', 4], ['{{RANDOM_SEQUENCE:0}}', 6]];
    }

    private function generate(SerialNumberFormatter $formatter, string $format): string
    {
        $method = new ReflectionMethod($formatter, 'generateSerialNumber');
        $method->setAccessible(true);

        return $method->invoke($formatter, $format);
    }
}
