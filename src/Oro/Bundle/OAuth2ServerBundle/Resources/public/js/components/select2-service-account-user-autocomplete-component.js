import Select2AclUserAutocompleteComponent from 'oro/select2-acl-user-autocomplete-component';
import __ from 'orotranslation/js/translator';

const ServiceAccountUserAutocompleteComponent = Select2AclUserAutocompleteComponent.extend({
    /**
     * @inheritdoc
     */
    constructor: function ServiceAccountUserAutocompleteComponent(options) {
        ServiceAccountUserAutocompleteComponent.__super__.constructor.call(this, options);
    },

    /**
     * @inheritdoc
     */
    setConfig: function(config) {
        config = ServiceAccountUserAutocompleteComponent.__super__.setConfig.call(this, config);
        config.formatNoMatches = term => term.trim()
            ? __('oro.oauth2server.client.owner.service_account.no_matches')
            : __('oro.oauth2server.client.owner.service_account.none_available');

        return config;
    }
});

export default ServiceAccountUserAutocompleteComponent;
