<?php

declare(strict_types=1);

namespace Imaginaria;

/**
 * Вспомогательные методы (ранее ModuleTools).
 */
final class Tools
{
    private function __construct()
    {
    }

    /**
     * Строит логарифмическое облако — рассчитывает значение size в зависимости от count.
     * У объектов в коллекции обязательно должны быть методы getCount() и setSize().
     *
     * @param array $aCollection Список тегов
     * @param int   $iMinSize    Минимальный размер
     * @param int   $iMaxSize    Максимальный размер
     * @return array
     */
    public static function MakeCloud($aCollection, $iMinSize = 1, $iMaxSize = 10)
    {
        if (count($aCollection)) {
            $iSizeRange = $iMaxSize - $iMinSize;

            $iMin = 10000;
            $iMax = 0;
            foreach ($aCollection as $oObject) {
                if ($iMax < $oObject->getCount()) {
                    $iMax = $oObject->getCount();
                }
                if ($iMin > $oObject->getCount()) {
                    $iMin = $oObject->getCount();
                }
            }
            $iMinCount = log($iMin + 1);
            $iMaxCount = log($iMax + 1);
            $iCountRange = $iMaxCount - $iMinCount;
            if ($iCountRange == 0) {
                $iCountRange = 1;
            }
            foreach ($aCollection as $oObject) {
                $iTagSize = $iMinSize + (log($oObject->getCount() + 1) - $iMinCount) * ($iSizeRange / $iCountRange);
                $oObject->setSize(round($iTagSize));
            }
        }
        return $aCollection;
    }

    /**
     * Преобразует спецсимволы в HTML-последовательность (как htmlspecialchars, но не трогает "&").
     *
     * @param string $sText
     * @return string
     */
    public static function Urlspecialchars($sText)
    {
        $aTable = get_html_translation_table();
        unset($aTable['&']);
        return strtr($sText ?? '', $aTable);
    }
}
