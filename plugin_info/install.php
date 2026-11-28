<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
require_once dirname(__FILE__) . '/../core/class/reveil.class.php';

function reveil_install() {
    reveil_update();
}

function reveil_update() {
    $previous = config::byKey('version', 'reveil', '');
    $current = reveil::pluginVersion();
    if ($previous !== $current) {
        log::add('reveil', 'info', 'Plugin Réveils ' . ($previous === '' ? 'installé' : 'mis à jour de ' . $previous . ' vers') . ' ' . $current . ' (voir docs/fr_FR/changelog.md)');
        config::save('version', $current, 'reveil');
    }
    if (config::byKey('switchTime', 'reveil', '') == '') {
        config::save('switchTime', '12:00', 'reveil');
    }
    if (config::byKey('academie', 'reveil', '') == '') {
        config::save('academie', 'Toulouse', 'reveil');
    }
    foreach (eqLogic::byType('reveil') as $eqLogic) {
        // équipements créés avant cette version : rendus visibles une seule fois
        if (!$eqLogic->getConfiguration('visibilityInit', 0)) {
            $eqLogic->setIsVisible(1);
            $eqLogic->setIsEnable(1);
            $eqLogic->setConfiguration('visibilityInit', 1);
        }
        if ($eqLogic->getConfiguration('presenceEnable', '') === '') {
            // contrôle de présence : actif seulement s'il était déjà réglé
            $eqLogic->setConfiguration('presenceEnable', $eqLogic->getConfiguration('presenceCmd', '') !== '' ? 1 : 0);
        }
        if ($eqLogic->getConfiguration('remiOnlyChild', '') === '') {
            $eqLogic->setConfiguration('remiOnlyChild', 1); // le Rémi ne sonne que les jours avec l'enfant
        }
        $eqLogic->save(); // (re)crée les commandes manquantes
    }
    try {
        reveilCalendar::refreshSchoolHolidays();
    } catch (Exception $e) {
        log::add('reveil', 'warning', 'Vacances scolaires non récupérées : ' . $e->getMessage());
    }
}

function reveil_remove() {
}