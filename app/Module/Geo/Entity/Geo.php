<?php
namespace Imaginaria\Module\Geo\Entity;

use Imaginaria\Core\Engine;
use Imaginaria\Core\Entity;
use Imaginaria\Module\Geo\Entity\City as ModuleGeo_EntityCity;
use Imaginaria\Module\Geo\Entity\Country as ModuleGeo_EntityCountry;
use Imaginaria\Module\Geo\Entity\Geo as ModuleGeo_EntityGeo;
use Imaginaria\Module\Geo\Entity\Region as ModuleGeo_EntityRegion;

/*-------------------------------------------------------
*
*   LiveStreet Engine Social Networking
*   Copyright © 2008 Mzhelskiy Maxim
*
*--------------------------------------------------------
*
*   Official site: www.livestreet.ru
*   Contact e-mail: rus.engine@gmail.com
*
*   GNU General Public License, version 2:
*   http://www.gnu.org/licenses/old-licenses/gpl-2.0.html
*
---------------------------------------------------------
*/

/**
 * Объект сущности гео-объекта
 *
 * @package modules.geo
 * @since 1.0
 */
class Geo extends Entity
{

    /**
     * Возвращает имя гео-объекта (сайт одноязычный — русский)
     *
     * @return string
     */
    public function getName()
    {
        return (string)$this->getNameRu();
    }

    /**
     * Возвращает гео-объект страны
     *
     * @return ModuleGeo_EntityGeo|null
     */
    public function getCountry()
    {
        if ($this->getType() == 'country') {
            return $this;
        }
        if ($oCountry = $this->_getDataOne('country')) {
            return $oCountry;
        }
        if ($this->getCountryId()) {
            $oCountry = $this->Geo()->GetCountryById($this->getCountryId());
            return $this->_aData['country'] = $oCountry;
        }
        return null;
    }

    /**
     * Возвращает тип гео-объекта
     *
     * @return null|string
     */
    public function getType()
    {
        if ($this instanceof ModuleGeo_EntityCity) {
            return 'city';
        } elseif ($this instanceof ModuleGeo_EntityRegion) {
            return 'region';
        } elseif ($this instanceof ModuleGeo_EntityCountry) {
            return 'country';
        }
        return null;
    }

    /**
     * Возвращает гео-объект региона
     *
     * @return ModuleGeo_EntityGeo|null
     */
    public function getRegion()
    {
        if ($this->getType() == 'region') {
            return $this;
        }
        if ($oRegion = $this->_getDataOne('region')) {
            return $oRegion;
        }
        if ($this->getRegionId()) {
            $oRegion = $this->Geo()->GetRegionById($this->getRegionId());
            return $this->_aData['region'] = $oRegion;
        }
        return null;
    }

    /**
     * Возвращает гео-объект города
     *
     * @return ModuleGeo_EntityGeo|null
     */
    public function getCity()
    {
        if ($this->getType() == 'city') {
            return $this;
        }
        if ($oCity = $this->_getDataOne('city')) {
            return $oCity;
        }
        if ($this->getCityId()) {
            $oCity = $this->Geo()->GetCityById($this->getCityId());
            return $this->_aData['city'] = $oCity;
        }
        return null;
    }
}