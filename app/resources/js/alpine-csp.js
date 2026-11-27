/**
 * ADR-04 — CSP-safe Alpine evaluator for Livewire 3.
 *
 * Livewire 3 bundles the standard Alpine build, whose evaluator compiles
 * expressions with `new AsyncFunction(...)` and therefore needs 'unsafe-eval'.
 * Alpine exposes setEvaluator()/setRawEvaluator(), so we swap that evaluator
 * for the expression interpreter of the official @alpinejs/csp build
 * (parser.js: tokenizer + AST evaluator, no eval). Everything else
 * (directives, magics like $wire, reactivity) stays the Livewire-bundled Alpine.
 *
 * Limits (same as @alpinejs/csp): no arrow functions, no `await`, no template
 * literals, no access to globals (window, document...). Complex logic goes into
 * Alpine.data() components registered in resources/js/components/*.js.
 */
import { generateRuntimeFunction } from '@alpinejs/csp/src/parser.js';

const cache = new Map();

function compile(expression) {
    if (!cache.has(expression)) {
        cache.set(expression, generateRuntimeFunction(expression));
    }

    return cache.get(expression);
}

export function installCspEvaluator(Alpine) {
    const handleError = (error, el, expression) => {
        console.warn(`Alpine Expression Error: ${error.message}\n\nExpression: "${expression}"\n\n`, el);
        setTimeout(() => {
            throw error;
        }, 0);
    };

    const dataStack = (el) => {
        const magics = {};
        Alpine.injectMagics(magics, el);

        return [magics, ...Alpine.closestDataStack(el)];
    };

    const deliver = (receiver, value, params) => {
        if (typeof value === 'function') {
            const next = value.apply(value, params);
            if (next instanceof Promise) {
                next.then((i) => receiver(i));
            } else {
                receiver(next);
            }
        } else if (value instanceof Promise) {
            value.then((i) => receiver(i));
        } else {
            receiver(value);
        }
    };

    function cspEvaluator(el, expression) {
        const stack = dataStack(el);

        if (typeof expression === 'function') {
            return (receiver = () => {}, { scope = {}, params = [] } = {}) => {
                try {
                    const result = expression.apply(Alpine.mergeProxies([scope, ...stack]), params);
                    deliver(receiver, result, []);
                } catch (error) {
                    handleError(error, el, expression);
                }
            };
        }

        if (el instanceof HTMLIFrameElement || el instanceof HTMLScriptElement) {
            throw new Error('Evaluating expressions on iframes or scripts is prohibited by the CSP evaluator');
        }

        return (receiver = () => {}, { scope = {}, params = [] } = {}) => {
            try {
                const completeScope = Alpine.mergeProxies([scope, ...stack]);
                const value = compile(expression)({ scope: completeScope, forceBindingRootScopeToFunctions: true });
                deliver(receiver, value, params);
            } catch (error) {
                handleError(error, el, expression);
            }
        };
    }

    function cspRawEvaluator(el, expression, extras = {}) {
        const scope = Alpine.mergeProxies([extras.scope ?? {}, ...dataStack(el)]);
        const params = extras.params ?? [];
        const result = compile(expression)({ scope, forceBindingRootScopeToFunctions: true });

        return typeof result === 'function' ? result.apply(scope, params) : result;
    }

    Alpine.setEvaluator(cspEvaluator);
    Alpine.setRawEvaluator(cspRawEvaluator);
}
