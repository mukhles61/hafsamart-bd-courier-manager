<?php

namespace Khairulkabir\Steadfast\Tables;

use Botble\Ecommerce\Tables\OrderTable;
use Khairulkabir\Steadfast\Tables\Actions\ReorderAction;

/**
 * Extends (never edits) ecommerce's own OrderTable to add a Reorder row
 * action, next to the existing Edit/Delete icons. Bound in place of
 * OrderTable::class from SteadfastServiceProvider::register() -- OrderTable
 * is only ever referenced from OrderController::index() in the whole
 * ecommerce plugin, so this rebind is scoped in practice to the orders
 * list page.
 */
class OrderTableWithReorder extends OrderTable
{
    public function setup(): void
    {
        parent::setup();

        $this->addAction(ReorderAction::make());
    }
}
