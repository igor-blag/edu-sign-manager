import { useBlockProps } from '@wordpress/block-editor';

export default function save( { attributes } ) {
    const { docTitle, docUrl, docHash } = attributes;

    if ( ! docUrl ) return null;

    return (
        <div { ...useBlockProps.save( { className: 'wp-block-file' } ) }>
            <a href={ docUrl } target="_blank" rel="noreferrer noopener">
                { docTitle || 'Без названия' }
            </a>
            
            { /* Имитируем стандартную кнопку скачивания */ }
            <a 
                href={ docUrl } 
                className="wp-block-file__button wp-element-button" 
                download 
            >
                Скачать (ЭП)
            </a>

            { docHash && (
                <div style={ { fontSize: '10px', color: '#666', marginTop: '5px' } }>
                    Проверочный хеш: <code>{ docHash }</code>
                </div>
            ) }
        </div>
    );
}