<?php
/*
Copyright (C) 2026 Emanuel Schäffer

This program is free software; you can redistribute it and/or
modify it under the terms of the GNU General Public License
as published by the Free Software Foundation; either version 2
of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, see
<https://www.gnu.org/licenses/>.
*/

namespace Musikverein\Module\Konzertmeister\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Musikverein\Module\Konzertmeister\Site\Helper\KonzertmeisterHelper;

class Dispatcher extends AbstractModuleDispatcher
{
    protected function getLayoutData(): array
    {
        $data = parent::getLayoutData();
        $all  = (new KonzertmeisterHelper())->getEvents($data['params']);

        $data['events']     = $all['upcoming'];
        $data['pastEvents'] = $all['past'];

        return $data;
    }
}
