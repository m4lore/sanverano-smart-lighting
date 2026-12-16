import Aura from '@primeuix/themes/aura'
import { definePreset } from '@primeuix/themes'

const steps = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950]
const neutral = Object.fromEntries(steps.map((n) => [n, `{neutral.${n}}`]))
const yellow = {
    background: '{traffic.yellow}',
    focusBackground: '{traffic.yellow}',
    color: '#000000',
    focusColor: '#000000',
}

export default definePreset(Aura, {
    primitive: { traffic: { yellow: '#f7b500' } },
    semantic: {
        primary: neutral,
        formField: { borderRadius: '9999rem' },
        colorScheme: {
            light: {
                surface: { 0: '#ffffff', ...neutral },
                primary: {
                    color: '#000000',
                    contrastColor: '#ffffff',
                    hoverColor: '{neutral.800}',
                    activeColor: '{neutral.700}',
                },
                highlight: yellow,
                text: { color: '#000000' },
            },
            dark: {
                surface: { 0: '#ffffff', ...neutral },
                primary: {
                    color: '#ffffff',
                    contrastColor: '#000000',
                    hoverColor: '{neutral.200}',
                    activeColor: '{neutral.300}',
                },
                highlight: yellow,
            },
        },
    },
    components: {
        tooltip: {
            colorScheme: {
                light: { root: { background: '#000000', color: '#ffffff' } },
                dark: { root: { background: '#ffffff', color: '#000000' } },
            },
        },
        dock: {
            root: {
                background: 'color-mix(in srgb, {content.background} 80%, transparent)',
                borderColor: '{content.border.color}',
                borderRadius: '9999rem',
                padding: '0.375rem',
            },
            item: { borderRadius: '9999rem', padding: '0.125rem' },
        },
    },
})
