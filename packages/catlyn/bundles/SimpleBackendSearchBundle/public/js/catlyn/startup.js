/**
 * Catlyn
 *
 * This source file is available under two different licenses:
 * - GNU General Public License version 3 (GPLv3)
 * - Pimcore Commercial License (PCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) Pimcore GmbH (http://www.pimcore.org)
 * @license    http://www.pimcore.org/license     GPLv3 and PCL
 */

catlyn.registerNS('catlyn.bundle.search');

/**
 * @private
 */
catlyn.bundle.search = Class.create({
    registry: null,

    initialize: function () {
        document.addEventListener(catlyn.events.preRegisterKeyBindings, this.registerKeyBinding.bind(this));
        document.addEventListener(catlyn.events.preMenuBuild, this.preMenuBuild.bind(this));
        document.addEventListener(catlyn.events.catlynReady, this.catlynReady.bind(this));
    },

    catlynReady: function () {
        this.registerSearchService();
    },

    registerKeyBinding: function () {
        catlyn.helpers.keyBindingMapping.quickSearch = function () {
            catlyn.globalmanager.get('searchImplementationRegistry').showQuickSearch();
        }
    },

    registerSearchService: function () {
        this.searchRegistry = catlyn.globalmanager.get('searchImplementationRegistry');

        //register search/selector
        this.searchRegistry.registerImplementation(new catlyn.bundle.search.element.service());
    },

    preMenuBuild: function (event) {
        new catlyn.bundle.search.layout.toolbar(event.detail.menu); //TODO: check if that works
    }
});

const searchBundle = new catlyn.bundle.search();