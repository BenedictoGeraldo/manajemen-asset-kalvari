<?php

namespace App\Support\Csp;

use Spatie\Csp\Directive;
use Spatie\Csp\Keyword;
use Spatie\Csp\Policy;
use Spatie\Csp\Preset;

class BasicPolicy implements Preset
{
    public function configure(Policy $policy): void
    {
        $isLocal = app()->isLocal();

        $connectSrc = [Keyword::SELF];
        $imgSrc = [Keyword::SELF, 'data:', 'blob:'];
        $scriptSrc = [
            Keyword::SELF,
            Keyword::UNSAFE_INLINE,
            Keyword::UNSAFE_EVAL,
            'https://cdn.jsdelivr.net',
            'https://cdn.tailwindcss.com',
        ];
        $styleSrc = [
            Keyword::SELF,
            Keyword::UNSAFE_INLINE,
            'https://fonts.googleapis.com',
        ];

        if ($isLocal) {
            $connectSrc[] = 'http://localhost:5173';
            $connectSrc[] = 'ws://localhost:5173';
            $imgSrc[] = 'http://localhost:5173';
            $scriptSrc[] = 'http://localhost:5173';
            $styleSrc[] = 'http://localhost:5173';
        }

        $policy
            ->add(Directive::BASE, Keyword::SELF)
            ->add(Directive::CONNECT, $connectSrc)
            ->add(Directive::DEFAULT, Keyword::SELF)
            ->add(Directive::FORM_ACTION, Keyword::SELF)
            ->add(Directive::IMG, $imgSrc)
            ->add(Directive::MEDIA, Keyword::SELF)
            ->add(Directive::OBJECT, Keyword::NONE)
            ->add(Directive::SCRIPT, $scriptSrc)
            ->add(Directive::STYLE, $styleSrc)
            ->add(Directive::FONT, [
                Keyword::SELF,
                'data:',
                'https://fonts.gstatic.com',
            ]);
    }
}
