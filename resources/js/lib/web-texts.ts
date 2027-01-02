import { useI18n } from '@cristian9751/sky-portal-component-library';
import { useMemo } from 'react';

/**
 * Texts of the web's own screens: the "<prefix>.*" keys of lang/{es,en,fr,de}.json, in the language
 * chosen with the library's language selector (useI18n), Spanish if a key is missing. ":name" in a
 * text is replaced by params.name.
 */
const files = import.meta.glob<Record<string, string>>('/lang/*.json', { eager: true, import: 'default' });
const dictionaries: Record<string, Record<string, string>> = Object.fromEntries(
    Object.entries(files).map(([path, dictionary]) => [path.split('/').pop()!.replace('.json', ''), dictionary]),
);

export type WebText = (key: string, params?: Record<string, string>) => string;

export function useWebText(prefix: string): WebText {
    const { lang } = useI18n();

    return useMemo(() => {
        const current = dictionaries[lang] ?? {};
        const spanish = dictionaries.es ?? {};

        return (key: string, params: Record<string, string> = {}) => {
            let text = current[`${prefix}.${key}`] ?? spanish[`${prefix}.${key}`] ?? key;
            for (const [name, value] of Object.entries(params)) {
                text = text.split(`:${name}`).join(value);
            }

            return text;
        };
    }, [lang, prefix]);
}
