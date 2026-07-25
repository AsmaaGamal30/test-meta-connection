<?php

use App\Services\Templates\TemplateVariableResolver;

it('finds every variable in a nested definition, without duplicates', function () {
    $definition = [
        'text' => 'Hi {{ name }}',
        'buttons' => [
            ['title' => 'Track {{ order }}', 'url' => 'https://example.com/{{order}}'],
        ],
    ];

    expect(TemplateVariableResolver::extract($definition))->toBe(['name', 'order']);
});

it('substitutes values wherever they appear', function () {
    $definition = [
        'text' => 'Hi {{ name }}',
        'buttons' => [['url' => 'https://example.com/{{ order }}']],
    ];

    expect(TemplateVariableResolver::substitute($definition, ['name' => 'Alice', 'order' => 'A-1']))
        ->toBe([
            'text' => 'Hi Alice',
            'buttons' => [['url' => 'https://example.com/A-1']],
        ]);
});

it('leaves a placeholder alone when no value is given', function () {
    expect(TemplateVariableResolver::substitute(['text' => 'Hi {{ name }}'], []))
        ->toBe(['text' => 'Hi {{ name }}']);
});

it('leaves non-string values untouched', function () {
    $definition = ['expires_in_days' => 3, 'sharable' => true, 'title' => '{{ title }}'];

    expect(TemplateVariableResolver::substitute($definition, ['title' => 'Feedback']))
        ->toBe(['expires_in_days' => 3, 'sharable' => true, 'title' => 'Feedback']);
});
