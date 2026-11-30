<?php

declare(strict_types=1);

namespace OpenColibri\Starter\DevKit\Tui;

use OpenColibri\Starter\DevKit\Step;

/**
 * Draws the plan of dev-kit:apply: a card per step with its cost, or the errors of the manifest.
 */
final class PlanView
{
    /**
     * @return list<string>
     */
    public static function draw(ShopState $state, int $width, int $height): array
    {
        return Draw::box(self::lines($state, $width - 4, $height - 2), $width, height: $height);
    }

    /**
     * The plan without its box, at this inner width and height.
     *
     * @return list<string>
     */
    public static function lines(ShopState $state, int $inner, int $height): array
    {
        [$errors, $plan] = $state->plan();
        $steps = $plan->steps ?? [];
        $lines = [
            Draw::spread(Draw::fg('▶', Draw::ACCENT) . ' ' . Draw::bold('PLAN'), Draw::fg((string) \count($steps), Draw::GRAY), $inner),
            Draw::rule($inner),
        ];

        if ([] !== $errors) {
            foreach ($errors as $error) {
                $lines = [...$lines, ...Draw::box(Draw::wrap('✘ ' . $error, $inner - 4, Draw::RED), $inner, Draw::RED)];
            }
        } elseif ([] === $steps) {
            $lines[] = '';
            $lines[] = Draw::fg('✔ The shop matches this state.', Draw::GREEN);
            $lines[] = Draw::fg('Change a setting to see what', Draw::DIM);
            $lines[] = Draw::fg('dev-kit:apply would run.', Draw::DIM);
        } else {
            $destructive = \count(array_filter($steps, static fn(Step $step): bool => $step->destructive));
            $lines[] = Draw::fg(\sprintf('dev-kit:apply runs %d %s', \count($steps), 1 === \count($steps) ? 'step' : 'steps'), Draw::GRAY)
                . ($destructive > 0 ? Draw::fg(' · ⚠ deletes data', Draw::RED) : '');
            $lines[] = '';

            foreach ($steps as $index => $step) {
                $lines = [...$lines, ...Draw::box(self::step($step, $index + 1, $inner - 4), $inner, $step->destructive ? Draw::RED : Draw::BORDER)];
            }
        }

        if (\count($lines) > $height) {
            $lines = [...\array_slice($lines, 0, $height - 1), Draw::fg('↓ more: widen the terminal', Draw::GRAY)];
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    private static function step(Step $step, int $number, int $width): array
    {
        $card = [
            Draw::fg((string) $number, Draw::PINK) . '  ' . Draw::bold($step->title),
            ...Draw::wrap('◷ ' . $step->costLabel(), $width, match ($step->cost) {
                Step::COST_INSTANT => Draw::GREEN,
                Step::COST_SHORT => Draw::CYAN,
                Step::COST_DOWNTIME => Draw::YELLOW,
                default => Draw::RED,
            }),
        ];

        foreach ($step->details as $detail) {
            $card = [...$card, ...Draw::wrap($detail, $width)];
        }

        if ($step->destructive) {
            $card[] = Draw::fg('⚠ deletes data', Draw::RED);
        }

        return $card;
    }
}
