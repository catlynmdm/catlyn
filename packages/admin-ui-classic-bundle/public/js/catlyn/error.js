catlyn.registerNS("catlyn.error.ValidationException");

/**
 * @private
 */
catlyn.error.ValidationException = function (message) {
    this.message = message;
    if ("captureStackTrace" in Error) { // V8's native method, fallback otherwise
        Error.captureStackTrace(this, catlyn.error.ValidationException);
    } else {
        this.stack = (new Error()).stack;
    }
}

catlyn.error.ValidationException.prototype = Object.create(Error.prototype);
catlyn.error.ValidationException.prototype.name = "ValidationException";
catlyn.error.ValidationException.prototype.constructor = catlyn.error.ValidationException;

/**
 * @private
 */
catlyn.error.ActionCancelledException = function (message) {
    this.message = message;
    if ("captureStackTrace" in Error) { // V8's native method, fallback otherwise
        Error.captureStackTrace(this, catlyn.error.ActionCancelledException);
    } else {
        this.stack = (new Error()).stack;
    }
}
catlyn.error.ActionCancelledException.prototype = Object.create(Error.prototype);
catlyn.error.ActionCancelledException.prototype.name = "ActionCancelledException";
catlyn.error.ActionCancelledException.prototype.constructor = catlyn.error.ActionCancelledException;
