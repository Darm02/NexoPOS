<?php

namespace Tests\Feature;

use Tests\TestCase;

class ErrorPageEscapingTest extends TestCase
{
    private const PAYLOAD = '"<script>alert(1)</script>" is not an instance of "FieldsService"';

    public function test_error_pages_escape_the_exception_message(): void
    {
        foreach ( [ 'exception', 'not-found-exception', 'not-enough-permissions' ] as $view ) {
            $html = view( 'pages.errors.' . $view, [
                'title' => 'Error',
                'message' => self::PAYLOAD,
                'back' => '/',
            ] )->render();

            $this->assertStringNotContainsString( '<script>alert(1)</script>', $html, $view );
            $this->assertStringContainsString( '&lt;script&gt;alert(1)&lt;/script&gt;', $html, $view );
        }
    }

    public function test_permission_page_keeps_the_line_break_of_its_message(): void
    {
        $html = view( 'pages.errors.not-enough-permissions', [
            'title' => 'Error',
            'message' => 'Not enough permissions.<br>Required permissions: read.orders',
            'back' => '/',
        ] )->render();

        $this->assertStringContainsString( 'Not enough permissions.<br />', $html );
        $this->assertStringNotContainsString( '&lt;br&gt;', $html );
    }
}
