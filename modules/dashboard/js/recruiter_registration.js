/**
 * @file
 * Defines Javascript behaviors recruiter registration.
 */

(function ($, Drupal) {
  'use strict';

  Drupal.behaviors.organizationNotFound = {
    attach: function(context, settings) {
      var $context = $(context);
      $context.find('a.not-found').click(function(event) {
        event.preventDefault();
        var checkbox = $context.find('input.not-found');
        checkbox.prop('checked', true);
        checkbox.change();
      });
    }
  }

})(jQuery, Drupal);
