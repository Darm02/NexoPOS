<?php

namespace Modules\StoreBranding\Settings;

use App\Classes\FormInput;
use App\Services\SettingsPage;

class BrandingSettings extends SettingsPage
{
    const IDENTIFIER = 'store-branding';

    const AUTOLOAD = true;

    public function __construct()
    {
        $this->form = [
            'title' => __m( 'Branding', 'StoreBranding' ),
            'description' => __m( 'Customise the sales receipt and the thermal ticket. The logo and store details come from the general and invoice settings.', 'StoreBranding' ),
            'tabs' => [
                'general' => [
                    'label' => __m( 'Documents', 'StoreBranding' ),
                    'fields' => [
                        FormInput::text(
                            label: __m( 'Brand Color', 'StoreBranding' ),
                            name: 'ns_branding_color',
                            value: ns()->option->get( 'ns_branding_color' ),
                            validation: 'nullable|regex:/^#[0-9a-fA-F]{6}$/',
                            description: __m( 'Hexadecimal color, such as #1f4d3a. Colors too light to be read on white are ignored.', 'StoreBranding' ),
                        ),
                        FormInput::text(
                            label: __m( 'Document Title', 'StoreBranding' ),
                            name: 'ns_branding_document_title',
                            value: ns()->option->get( 'ns_branding_document_title' ),
                            validation: 'nullable|max:60',
                            description: __m( 'Heading of the sales receipt. Leave empty to use "Sales receipt".', 'StoreBranding' ),
                        ),
                        FormInput::text(
                            label: __m( 'Tax Name', 'StoreBranding' ),
                            name: 'ns_branding_tax_label',
                            value: ns()->option->get( 'ns_branding_tax_label' ),
                            validation: 'nullable|max:20',
                            description: __m( 'How the tax is named on the documents, such as VAT or GST. Leave empty to use "Tax".', 'StoreBranding' ),
                        ),
                        FormInput::textarea(
                            label: __m( 'Legal Note', 'StoreBranding' ),
                            name: 'ns_branding_footer',
                            value: ns()->option->get( 'ns_branding_footer' ),
                            validation: 'nullable|max:300',
                            description: __m( 'Printed at the bottom of both documents, for example to state that they are not tax documents.', 'StoreBranding' ),
                        ),
                    ],
                ],
            ],
        ];
    }
}
