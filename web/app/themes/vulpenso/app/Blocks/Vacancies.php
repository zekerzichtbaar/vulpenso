<?php

namespace App\Blocks;

use StoutLogic\AcfBuilder\FieldsBuilder;

class Vacancies extends BaseBlock
{
    public $name = 'Vacatures';
    public $description = 'Toont openstaande vacatures.';
    public $category = 'formatting';
    public $keywords = ['vacatures', 'vacancies', 'jobs'];
    public $post_types = [];
    public $parent = [];
    public $mode = 'edit';
    public $view = 'blocks.vacancies';

    public $supports = [
        'full_height' => false,
        'anchor' => false,
        'mode' => 'edit',
        'multiple' => true,
        'supports' => ['mode' => false],
        'jsx' => true,
    ];

    public function getVacancies(): array
    {
        $input = get_field('input');

        if ($input === 'choose') {
            return $this->formatPosts(get_field('vacancies') ?: []);
        }

        return $this->formatPosts($this->getDefaultPosts());
    }

    protected function getDefaultPosts(): array
    {
        return get_posts([
            'post_type'      => 'vacancy',
            'posts_per_page' => -1,
            'orderby'        => 'menu_order date',
            'order'          => 'ASC',
        ]);
    }

    protected function formatPosts(array $posts): array
    {
        return array_map(function ($post) {
            return [
                'id'      => $post->ID,
                'title'   => apply_filters('the_title', $post->post_title),
                'content' => apply_filters('the_content', $post->post_content),
            ];
        }, $posts);
    }

    public function with(): array
    {
        return array_merge(
            $this->getCommonFields(),
            [
                'input'     => get_field('input'),
                'vacancies' => $this->getVacancies(),
            ]
        );
    }

    public function fields(): \StoutLogic\AcfBuilder\FieldsBuilder
    {
        $acfFields = new FieldsBuilder('Vacancies');

        return $acfFields;
    }

    public function enqueue(): void
    {
        //
    }
}
