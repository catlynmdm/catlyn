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

 catlyn.registerNS("catlyn.events.x");

 /**
  * is called when the corresponding plugin is uninstalled via Catlyn backend UI
  */
 catlyn.events.uninstall = "catlyn.uninstall";
 
 /**
  * Catlyn backend UI is loaded
  * viewport is passed as parameter
  */
 catlyn.events.catlynReady = "catlyn.ready";

 /**
  * before asset is opened
  * asset and type are passed as parameters
  */
 catlyn.events.preOpenAsset = "catlyn.asset.preOpen";
 
 /**
  * after asset is opened
  * asset and type are passed as parameters
  */
 catlyn.events.postOpenAsset = "catlyn.asset.postOpen";
 
 /**
  * before asset is saved
  * asset id and task is passed as parameter
  */
 catlyn.events.preSaveAsset = "catlyn.asset.preSave";
 
 /**
  * after asset is saved
  * asset id is passed as parameter
  */
 catlyn.events.postSaveAsset = "catlyn.asset.postSave";
 
 /**
  * before asset is deleted
  * asset id is passed as parameter
  */
 catlyn.events.preDeleteAsset = "catlyn.asset.preDelete";
 
 /**
  * after asset is deleted
  * asset id is passed as parameter
  */
 catlyn.events.postDeleteAsset = "catlyn.asset.postDelete";
 
 /**
  * before document is opened
  * document and type are passed as parameters
  */
 catlyn.events.preOpenDocument = "catlyn.document.preOpen";
 
 /**
  * after document is opened
  * document and type are passed as parameters
  */
 catlyn.events.postOpenDocument = "catlyn.document.postOpen";
 
 /**
  * before document is saved
  * document, type, task and onlySaveVersion are passed as parameters
  */
 catlyn.events.preSaveDocument = "catlyn.document.preSave";
 
 /**
  * after document is saved
  * document, type, task and onlySaveVersion are passed as parameters
  */
 catlyn.events.postSaveDocument = "catlyn.document.postSave";
 
 /**
  * before document is deleted
  * document id is passed as parameter
  */
 catlyn.events.preDeleteDocument = "catlyn.document.preDelete";
 
 /**
  * after document is deleted
  * document id is passed as parameter
  */
 catlyn.events.postDeleteDocument = "catlyn.document.postDelete";
 
 /**
  * after the document is successfully created in the tree
  * document id is passed as parameter
  */
 catlyn.events.postAddDocumentTree = "catlyn.documentTree.postAdd";
 
 /**
  * before object is opened
  * object and type are passed as parameters
  */
 catlyn.events.preOpenObject = "catlyn.object.preOpen";
 
 /**
  * after object is opened
  * object and type are passed as parameters
  */
 catlyn.events.postOpenObject = "catlyn.object.postOpen";
 
 /**
  * before object is saved
  * object and type are passed as parameters
  */
 catlyn.events.preSaveObject = "catlyn.object.preSave";
 
 /**
  * after object is saved
  * object is passed as parameter
  */
 catlyn.events.postSaveObject = "catlyn.object.postSave";
 
 /**
  * before object is deleted
  * object id is passed as parameter
  */
 catlyn.events.preDeleteObject = "catlyn.object.preDelete";
 
 /**
  * after object is deleted
  * object id is passed as parameter
  */
 catlyn.events.postDeleteObject = "catlyn.object.postDelete";
 
 /**
  * after the object is successfully created in the tree
  * object id is passed as parameter
  */
 catlyn.events.postAddObjectTree = "catlyn.objectTree.postAdd";
 
 /**
  * called before navigation menu is created
  */
 catlyn.events.preCreateMenuOption = "catlyn.menuOption.preCreate";
 
 /**
  * @internal
  *
  * fired when asset metadata editor tab is created
  * editor and eventParams are passed as parameter
  */
 catlyn.events.preCreateAssetMetadataEditor = "catlyn.assetMetadataEditor.preCreate";
 
 /**
  * before opening the grid config dialog
  * url returning the metadata definitions is passed as parameter
  */
 catlyn.events.prepareAssetMetadataGridConfigurator = "catlyn.gridConfigurator.assetMetadata.prepare";
 
 /**
  * before context menu is opened
  * menu, tree and asset are passed as parameters
  */
 catlyn.events.prepareAssetTreeContextMenu = "catlyn.assetTreeContextMenu.prepare";
 
 /**
  * before context menu is opened
  * menu, tree and object are passed as parameters
  */
 catlyn.events.prepareObjectTreeContextMenu = "catlyn.objectTreeContextMenu.prepare";
 
 /**
  * before context menu is opened
  * menu, tree and document are passed as parameters
  */
 catlyn.events.prepareDocumentTreeContextMenu = "catlyn.documentTreeContextMenu.prepare";
 
 /**
  * before context menu is opened
  * allowedTypes array and source is passed as parameters
  */
 catlyn.events.prepareClassLayoutContextMenu = "catlyn.classLayoutContextMenu.prepare";
 
 /**
  * before context menu is opened on object folder
  * menu, grid and selectedRows are passed as parameters
  */
 catlyn.events.prepareOnRowContextmenu = "catlyn.onRowContextMenu.prepare";
 
 /**
  * before the data object is opened, after a tree node has been clicked
  * node item is passed as parameter
  */
 catlyn.events.prepareOnObjectTreeNodeClick = "catlyn.objectTreeNode.onClick";

/**
 * extends the affected nodes array on catlyn.elementservice.getAffectedNodes()
 */
catlyn.events.prepareAffectedNodes = "catlyn.treeNode.prepareAffectedNodes";

/**
  * before the data object grid folder configuration is loaded from the server.
  * request configuration is passed as parameter
  */
 catlyn.events.preGetObjectFolder = "catlyn.objectFolder.preGet";
 
 /**
  * before the data object grid items are loaded from the server
  * request configuration are passed as parameter
  */
 catlyn.events.preCreateObjectGrid = "catlyn.objectGrid.preCreate";
 
 /**
  * fired when a report has been opened
  * report grid panel gets passed as parameters
  */
 catlyn.events.postOpenReport = "catlyn.report.postOpen";
 
 /**
  *  before translations is edited
  *  translation and domain are passed as parameters
  */
 catlyn.events.preEditTranslations = "catlyn.translations.preEdit";
 
 /**
  * before document types grid loaded
  * grid and object are passed as parameters
  */
 catlyn.events.prepareDocumentTypesGrid = "catlyn.documentTypesGrid.prepare";

/**
 * before key bindings are registered
 * enable registering outside of core
 */
 catlyn.events.preRegisterKeyBindings = "catlyn.keyBindings.preRegister";

/**
 * before building menu
 * for adding menu entries with priorities to be sorted
 */
 catlyn.events.preMenuBuild = "catlyn.menu.preBuild";

/**
 * post building menu
 * for having full menu
 */
catlyn.events.postMenuBuild = "catlyn.menu.postBuild";

/**
 *  event for manipulating the wysiwyg config
 *  use it to change the final config that is passed
 *  the config and the editor context are passed as parameters
 */
catlyn.events.createWysiwygConfig = "catlyn.wysiwyg.createConfig";

/**
 *  start event for the editor to create the config
 *  config and context are passed as parameters
 */
catlyn.events.initializeWysiwyg = "catlyn.wysiwyg.initialize";

/**
 *  event for binding the editor to a field
 *  change event is registered here
 *  textarea and context are passed as parameters
 */
catlyn.events.createWysiwyg = "catlyn.wysiwyg.create";

/**
 *  change event needs to be fired by the editor implementation
 *  e, data and context are passed as parameters
 */
catlyn.events.changeWysiwyg = "catlyn.wysiwyg.change";

/**
 *  fired when an element is dropped
 *  create a link for documents, objects and assets
 *  target, dd, e, data and context are passed as parameters
 */
catlyn.events.onDropWysiwyg = "catlyn.wysiwyg.onDrop";

/**
 *  before the field of the editor is destroyed
 *  editor is destroyed here
 *  context is passed as parameters
 */
catlyn.events.beforeDestroyWysiwyg = "catlyn.wysiwyg.beforeDestroy";

/**
 * after settings tab of page is opened
 * layout and document are passed as parameter
 */
catlyn.events.prepareDocumentPageSettingsLayout = "catlyn.documentPageSettingsLayout.prepare";

/**
 * fired when global language is changed
 * layout and document are passed as parameter
 */
catlyn.events.globalLanguageChanged = "catlyn.globalLanguage.changed";

/**
 * fired when object key is edited
 * object and key are passed as parameter
 */
catlyn.events.postEditObjectKey = "catlyn.objectKey.postEdit";

/**
 * fired when asset key is edited
 * asset and key are passed as parameter
 */
catlyn.events.postEditAssetKey = "catlyn.assetKey.postEdit";

/**
 * fired when document key is edited
 * document and key are passed as parameter
 */
catlyn.events.postEditDocumentKey = "catlyn.documentKey.postEdit";

/**
 * fired after basic perspective element trees were  built
 *  array of custom perspective element trees  are passed as parameter
 */
catlyn.events.postBuildPerspectiveElementTree = "catlyn.elementTree.perspective.postBuild";
