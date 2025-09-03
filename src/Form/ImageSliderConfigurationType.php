<?php

declare(strict_types=1);

namespace Oksydan\IsImageslider\Form;

use Oksydan\IsImageslider\Configuration\SliderConfiguration;
use PrestaShopBundle\Form\Admin\Type\MultistoreConfigurationType;
use PrestaShopBundle\Form\Admin\Type\SwitchType;
use PrestaShopBundle\Form\Admin\Type\TranslatorAwareType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Range;

if (!defined('_PS_VERSION_')) {
    exit;
}

class ImageSliderConfigurationType extends TranslatorAwareType
{
    /**
     * {@inheritdoc}
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $minTime = 1000;
        $maxTime = 60000;

        $builder
            ->add('speed', TextType::class, [
                'attr' => ['class' => 'col-md-4 col-lg-2'],
                'required' => true,
                'label' => $this->trans('Speed', 'Modules.Isimageslider.Admin'),
                'help' => $this->trans('The duration of the transition between two slides.', 'Modules.Isimageslider.Admin'),
                'multistore_configuration_key' => SliderConfiguration::HOMESLIDER_SPEED,
                'constraints' => [
                    new Range([
                        'min' => $minTime,
                        'max' => $maxTime,
                    ]),
                ],
            ])
            ->add('pause', SwitchType::class, [
                'label' => $this->trans('Pause on hover', 'Modules.Isimageslider.Admin'),
                'help' => $this->trans('Stop sliding when the mouse cursor is over the slideshow.', 'Modules.Isimageslider.Admin'),
                'multistore_configuration_key' => SliderConfiguration::HOMESLIDER_PAUSE_ON_HOVER,
            ])
            ->add('wrap', SwitchType::class, [
                'label' => $this->trans('Wrap', 'Modules.Isimageslider.Admin'),
                'help' => $this->trans('Loop or stop after the last slide.', 'Modules.Isimageslider.Admin'),
                'multistore_configuration_key' => SliderConfiguration::HOMESLIDER_WRAP,
            ]);
    }

    /**
     * {@inheritdoc}
     *
     * @see MultistoreConfigurationTypeExtension
     */
    public function getParent(): string
    {
        return MultistoreConfigurationType::class;
    }
}
