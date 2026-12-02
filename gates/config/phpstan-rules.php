<?php

declare(strict_types=1);

use Gates\PhpStan\ControllerReturnTypeRule;
use Gates\PhpStan\HtmlConstructionRule;
use Gates\PhpStan\HtmlMarkupCallableRule;
use Gates\PhpStan\HtmlMarkupReadRule;
use Gates\PhpStan\KindContractRule;
use Gates\PhpStan\KindNewRule;
use Gates\PhpStan\KindRuleFactory;
use Gates\PhpStan\KindShapeRule;
use Gates\PhpStan\ModuleSqlCallableRule;
use Gates\PhpStan\ModuleSqlRule;
use Gates\PhpStan\NotifierCallRule;
use Gates\PhpStan\PlainKindShapeRule;
use Gates\PhpStan\PolicyShapeRule;
use Gates\PhpStan\RenderTreeInputRule;
use Gates\PhpStan\RuleFactory;
use Gates\PhpStan\SanitizedHtmlRule;
use Gates\PhpStan\SchemaExpressionRule;
use Gates\PhpStan\SeedWritesRule;
use Gates\PhpStan\TaggedServiceTypeRule;
use Gates\PhpStan\TemplateUsageProvider;

// Every factory below is consumed by PHPStan's real container, including its dependencies.
$services = ['aic.ruleFactory' => ['class' => RuleFactory::class]];

foreach ([HtmlMarkupCallableRule::class, HtmlMarkupReadRule::class, ModuleSqlCallableRule::class, ModuleSqlRule::class, RenderTreeInputRule::class, TaggedServiceTypeRule::class] as $class) {
    $services[] = [
        'arguments' => [$class],
        'class' => $class,
        'factory' => ['@aic.ruleFactory', '__invoke'],
        'tags' => ['phpstan.rules.rule'],
    ];
}

// The kind contracts (#387, #388): the rules that read the classes a type names.
$services['aic.kindRuleFactory'] = ['class' => KindRuleFactory::class];

$kindRules = [KindContractRule::class, KindNewRule::class, KindShapeRule::class, PlainKindShapeRule::class];

foreach ($kindRules as $kindRule) {
    $services[] = [
        'arguments' => [$kindRule],
        'class' => $kindRule,
        'factory' => ['@aic.kindRuleFactory', '__invoke'],
        'tags' => ['phpstan.rules.rule'],
    ];
}

// Templates run as templates (#155): the dead-code detector learns what they read.
$services[] = [
    'class' => TemplateUsageProvider::class,
    'tags' => ['shipmonk.deadCode.memberUsageProvider'],
];

return [
    'rules' => [
        HtmlConstructionRule::class,
        NotifierCallRule::class,
        ControllerReturnTypeRule::class,
        PolicyShapeRule::class,
        SanitizedHtmlRule::class,
        SchemaExpressionRule::class,
        SeedWritesRule::class,
    ],
    'services' => $services,
];
