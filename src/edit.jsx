import { useSelect } from '@wordpress/data';
import { SelectControl, PanelBody, Placeholder } from '@wordpress/components';
import { InspectorControls, useBlockProps, RichText } from '@wordpress/block-editor';

export default function Edit( { attributes, setAttributes } ) {
    const { docId, docTitle, docUrl } = attributes;
    const blockProps = useBlockProps( { className: 'wp-block-file' } );

    const documents = useSelect( ( select ) => {
        return select( 'core' ).getEntityRecords( 'postType', 'edu_document', { per_page: -1 } );
    }, [] );

    const onChangeDoc = ( id ) => {
        const selected = ( documents || [] ).find( d => d.id === parseInt( id ) );
        if ( selected ) {
            setAttributes( { 
                docId: selected.id,
                docTitle: selected.title.rendered,
                docUrl: selected.meta._edu_signed_url,
                docHash: selected.meta._edu_hash
            } );
        }
    };

    return (
        <div { ...blockProps }>
            <InspectorControls>
                <PanelBody title="Настройки документа">
                    <SelectControl
                        label="Выберите документ из системы"
                        value={ docId }
                        options={ [
                            { label: '--- Выберите файл ---', value: 0 },
                            ...( documents || [] ).map( d => ( {
                                label: d.title.rendered,
                                value: d.id
                            } ) )
                        ] }
                        onChange={ onChangeDoc }
                    />
                </PanelBody>
            </InspectorControls>

            { docUrl ? (
                <>
                    <RichText
                        tagName="a"
                        value={ docTitle }
                        onChange={ ( val ) => setAttributes( { docTitle: val } ) }
                        placeholder="Название файла..."
                    />
                    <button className="wp-block-file__button">Скачать (ЭП)</button>
                </>
            ) : (
                <Placeholder icon="pdf" label="Документ с ЭП" instructions="Выберите документ в панели настроек справа">
                    { ! documents && 'Загрузка списка документов...' }
                </Placeholder>
            ) }
        </div>
    );
}