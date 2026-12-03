<?php

namespace LaveroAdmin\Admin\Seo\Traits;

use LaveroAdmin\Admin\Form;
use LaveroAdmin\Admin\Grid;
use LaveroAdmin\Admin\Seo\Seo;
use LaveroAdmin\Admin\Show;

/**
 * Drop into any LaveroAdmin AdminController to automatically attach SEO fields
 * to its Grid, Detail (Show), and Create/Edit Form without modifying the model's table.
 */
trait HasSeoFields
{
    public function __construct()
    {
        $this->registerSeoHooks();
    }

    protected function registerSeoHooks(): void
    {
        if (!Seo::enabled() || !method_exists($this, 'registerHook')) {
            return;
        }

        $this->registerHook('alterGrid', static function ($controller, Grid $grid): Grid {
            return Seo::attachGrid($grid);
        });

        $this->registerHook('alterDetail', static function ($controller, Show $show): Show {
            return Seo::attachShow($show);
        });

        $this->registerHook('alterForm', static function ($controller, Form $form): Form {
            return Seo::attachForm($form);
        });
    }
}
