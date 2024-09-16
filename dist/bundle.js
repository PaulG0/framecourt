(function webpackUniversalModuleDefinition(root, factory) {
	if(typeof exports === 'object' && typeof module === 'object')
		module.exports = factory();
	else if(typeof define === 'function' && define.amd)
		define([], factory);
	else if(typeof exports === 'object')
		exports["main"] = factory();
	else
		root["main"] = factory();
})(self, () => {
return /******/ (() => { // webpackBootstrap
/******/ 	"use strict";
/******/ 	var __webpack_modules__ = ({

/***/ "@babel/plugin-transform-modules-commonjs":
/*!***********************************************************!*\
  !*** external "@babel/plugin-transform-modules-commonjs" ***!
  \***********************************************************/
/***/ ((module) => {

module.exports = require("@babel/plugin-transform-modules-commonjs");

/***/ }),

/***/ "babel":
/*!************************!*\
  !*** external "babel" ***!
  \************************/
/***/ ((module) => {

module.exports = require("babel");

/***/ }),

/***/ "crypto-js":
/*!****************************!*\
  !*** external "crypto-js" ***!
  \****************************/
/***/ ((module) => {

module.exports = require("crypto-js");

/***/ }),

/***/ "postcss-cli":
/*!******************************!*\
  !*** external "postcss-cli" ***!
  \******************************/
/***/ ((module) => {

module.exports = require("postcss-cli");

/***/ }),

/***/ "tailwind":
/*!***************************!*\
  !*** external "tailwind" ***!
  \***************************/
/***/ ((module) => {

module.exports = require("tailwind");

/***/ })

/******/ 	});
/************************************************************************/
/******/ 	// The module cache
/******/ 	var __webpack_module_cache__ = {};
/******/ 	
/******/ 	// The require function
/******/ 	function __webpack_require__(moduleId) {
/******/ 		// Check if module is in cache
/******/ 		var cachedModule = __webpack_module_cache__[moduleId];
/******/ 		if (cachedModule !== undefined) {
/******/ 			return cachedModule.exports;
/******/ 		}
/******/ 		// Create a new module (and put it into the cache)
/******/ 		var module = __webpack_module_cache__[moduleId] = {
/******/ 			// no module.id needed
/******/ 			// no module.loaded needed
/******/ 			exports: {}
/******/ 		};
/******/ 	
/******/ 		// Execute the module function
/******/ 		__webpack_modules__[moduleId](module, module.exports, __webpack_require__);
/******/ 	
/******/ 		// Return the exports of the module
/******/ 		return module.exports;
/******/ 	}
/******/ 	
/************************************************************************/
/******/ 	
/******/ 	// startup
/******/ 	// Load entry module and return exports
/******/ 	// This entry module used 'module' so it can't be inlined
/******/ 	__webpack_require__("@babel/plugin-transform-modules-commonjs");
/******/ 	__webpack_require__("babel");
/******/ 	__webpack_require__("crypto-js");
/******/ 	__webpack_require__("postcss-cli");
/******/ 	var __webpack_exports__ = __webpack_require__("tailwind");
/******/ 	
/******/ 	return __webpack_exports__;
/******/ })()
;
});
//# sourceMappingURL=bundle.js.map