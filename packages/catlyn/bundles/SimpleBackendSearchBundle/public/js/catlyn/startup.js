/**
 * Catlyn
 *
 * This source file is licensed under the GNU General Public License version 3 (GPLv3).
 *
 * Full copyright and license information is available in
 * LICENSE.md and NOTICE.md which are distributed with this source code.
 *
 * @copyright  Copyright (c) Catlyn contributors and the original authors (see NOTICE.md)
 * @license    https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License version 3 (GPLv3)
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