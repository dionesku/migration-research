<?php namespace Nextico\Structure\Models;

use Model;

class LayerOneSettings extends Model
{
    public $implement = ['System.Behaviors.SettingsModel'];

    // A unique code
    public $settingsCode = 'layer_one_settings';

    // Reference to field configuration
    public $settingsFields = 'fields.yaml';
}