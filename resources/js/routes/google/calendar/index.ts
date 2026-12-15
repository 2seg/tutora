import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Google\ChooseGoogleCalendarController::__invoke
* @see app/Http/Controllers/Google/ChooseGoogleCalendarController.php:19
* @route '/auth/google/calendar'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/auth/google/calendar',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Google\ChooseGoogleCalendarController::__invoke
* @see app/Http/Controllers/Google/ChooseGoogleCalendarController.php:19
* @route '/auth/google/calendar'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Google\ChooseGoogleCalendarController::__invoke
* @see app/Http/Controllers/Google/ChooseGoogleCalendarController.php:19
* @route '/auth/google/calendar'
*/
update.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

const calendar = {
    update: Object.assign(update, update),
}

export default calendar