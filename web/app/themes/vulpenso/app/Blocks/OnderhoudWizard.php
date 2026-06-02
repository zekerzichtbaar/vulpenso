<?php

namespace App\Blocks;

use StoutLogic\AcfBuilder\FieldsBuilder;

class OnderhoudWizard extends BaseBlock
{
    public $name = 'Onderhoud wizard';
    public $description = 'Voltooi-stap voor de onderhoudsaanvraag met voortgangsbalk en formulier.';
    public $category = 'formatting';
    public $keywords = ['onderhoud', 'wizard', 'formulier', 'aanvraag'];
    public $post_types = [];
    public $parent = [];
    public $mode = 'edit';
    public $view = 'blocks.onderhoud-wizard';

    public $supports = [
        'full_height' => false,
        'anchor' => false,
        'mode' => 'edit',
        'multiple' => true,
        'supports' => ['mode' => false],
        'jsx' => true,
    ];

    public function with(): array
    {
        return array_merge(
            $this->getCommonFields(),
            [
                'gravity_form_id' => get_field('gravity_form_id'),
            ]
        );
    }

    public function fields(): \StoutLogic\AcfBuilder\FieldsBuilder
    {
        $acfFields = new FieldsBuilder('OnderhoudWizard');

        return $acfFields;
    }

    public function enqueue(): void
    {
        //
    }
}
