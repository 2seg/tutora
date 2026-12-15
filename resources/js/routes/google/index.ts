import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
import calendar from './calendar'
/**
* @see \App\Http\Controllers\Google\ConnectGoogleController::__invoke
* @see app/Http/Controllers/Google/ConnectGoogleController.php:21
* @route '/auth/google'
*/
export const connect = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connect.url(options),
    method: 'get',
})

connect.definition = {
    methods: ["get","head"],
    url: '/auth/google',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Google\ConnectGoogleController::__invoke
* @see app/Http/Controllers/Google/ConnectGoogleController.php:21
* @route '/auth/google'
*/
connect.url = (options?: RouteQueryOptions) => {
    return connect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Google\ConnectGoogleController::__invoke
* @see app/Http/Controllers/Google/ConnectGoogleController.php:21
* @route '/auth/google'
*/
connect.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Google\ConnectGoogleController::__invoke
* @see app/Http/Controllers/Google/ConnectGoogleController.php:21
* @route '/auth/google'
*/
connect.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: connect.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Google\GoogleCallbackController::__invoke
* @see app/Http/Controllers/Google/GoogleCallbackController.php:22
* @route '/auth/google/callback'
*/
export const callback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

callback.definition = {
    methods: ["get","head"],
    url: '/auth/google/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Google\GoogleCallbackController::__invoke
* @see app/Http/Controllers/Google/GoogleCallbackController.php:22
* @route '/auth/google/callback'
*/
callback.url = (options?: RouteQueryOptions) => {
    return callback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Google\GoogleCallbackController::__invoke
* @see app/Http/Controllers/Google/GoogleCallbackController.php:22
* @route '/auth/google/callback'
*/
callback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Google\GoogleCallbackController::__invoke
* @see app/Http/Controllers/Google/GoogleCallbackController.php:22
* @route '/auth/google/callback'
*/
callback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: callback.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Google\DisconnectGoogleController::__invoke
* @see app/Http/Controllers/Google/DisconnectGoogleController.php:19
* @route '/auth/google'
*/
export const disconnect = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: disconnect.url(options),
    method: 'delete',
})

disconnect.definition = {
    methods: ["delete"],
    url: '/auth/google',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Google\DisconnectGoogleController::__invoke
* @see app/Http/Controllers/Google/DisconnectGoogleController.php:19
* @route '/auth/google'
*/
disconnect.url = (options?: RouteQueryOptions) => {
    return disconnect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Google\DisconnectGoogleController::__invoke
* @see app/Http/Controllers/Google/DisconnectGoogleController.php:19
* @route '/auth/google'
*/
disconnect.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: disconnect.url(options),
    method: 'delete',
})

const google = {
    connect: Object.assign(connect, connect),
    callback: Object.assign(callback, callback),
    calendar: Object.assign(calendar, calendar),
    disconnect: Object.assign(disconnect, disconnect),
}

export default google