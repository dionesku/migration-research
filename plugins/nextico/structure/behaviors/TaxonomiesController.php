<?php namespace Nextico\Structure\Behaviors;

use Backend\Classes\ControllerBehavior;
use Config;
use Lang;
use Backend\Behaviors\FormController;

class TaxonomiesController extends FormController  
{
    
    /**
     * @var string Default context for "create" pages.
     */
    const CONTEXT_CREATE = 'create';

    /**
     * @var string Default context for "update" pages.
     */
    const CONTEXT_UPDATE = 'update';

    /**
     * @var string Default context for "preview" pages.
     */
    const CONTEXT_PREVIEW = 'preview';
    
    protected $context;
    
    /**
     * @var \Backend\Widgets\Form Reference to the widget object.
     */
    protected $formWidget;
    
    /**
     * @var Reference to the extended object.
     */
    protected $controller;

    /**
     * Constructor
     */
    public function __construct($controller)
    {
        $this->controller = $controller;
        parent::__construct($controller);
    }

    
    /**
     * Override the FormController update method to allow us to prepare the $model->tax field based on the taxonomy relations
     *
     * @param int $recordId Record identifier
     * @param string $context Form context
     * @return void
     */
    public function update($recordId = null, $context = null)
    {
        try {
            $this->context = strlen($context) ? $context : $this->getConfig('update[context]', self::CONTEXT_UPDATE);
            $this->controller->pageTitle = $this->controller->pageTitle ?: $this->getLang(
                "{$this->context}[title]",
                'backend::lang.form.update_title'
            );

            $model = $this->controller->formFindModelObject($recordId)->with('taxonomies')->find($recordId);
            $modelData = $model->toArray();
            $tax = [];
            
            foreach($model->taxonomies as $modelTaxonomy) {
                $rootId = $modelTaxonomy->getRootId();
                $tax[$rootId][] = [
                    'tax' => $modelTaxonomy->id
                ];
                
            }
            
            $modelData['tax'] = $tax;
            $model->fill($modelData);

            $this->initForm($model);
        }
        catch (Exception $ex) {
            $this->handleError($ex);
        }
    }
    
    /**
     * Parses in some default variables to a language string defined in config.
     *
     * @param string $name Configuration property containing the language string
     * @param string $default A default language string to use if the config is not found
     * @param array $extras Any extra params to include in the language string variables
     * @return string The translated string.
     */
    protected function getLang($name, $default = null, $extras = [])
    {
        $name = $this->getConfig($name, $default);
        $vars = [
            'name' => Lang::get($this->getConfig('name', 'backend::lang.model.name'))
        ];
        $vars = array_merge($vars, $extras);
        return Lang::get($name, $vars);
    }
    
    /**
     * Intercept the form after saving and preprocess the tax field into actual item::taxonomies 
     * The item::tax field is unset in item::beforeValidate 
     * @param type $model
     */
    public function formAfterSave($model) {
        
        $this->formWidget = $this->formGetWidget(); 
        $formData = $this->formWidget->getSaveData();
        $sessionKey = $this->formWidget->getSessionKey();
        $taxOptions = [];

        foreach($formData['tax'] as $k => $v) {
            foreach($v as $kk => $vv) {
                $taxOptions[] = $vv['tax'];
            }
        }

        $model->taxonomies()->sync($taxOptions, $sessionKey); 

    }
}