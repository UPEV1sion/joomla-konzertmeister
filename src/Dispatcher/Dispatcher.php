<?php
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
