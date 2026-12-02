<?php

namespace App\Controllers;

use App\Services\TemplateDesignerService;
use Throwable;

class TemplateDesignerController extends BaseController
{
    private TemplateDesignerService $templates;

    public function __construct()
    {
        $this->templates = new TemplateDesignerService();
    }

    public function index()
    {
        // GrapesJS manages its editor controls with dynamic style attributes.
        // Keep the exception page-scoped; style elements still require the CSP nonce.
        $this->response->getCSP()->addStyleSrcAttr('unsafe-inline');
        $this->templates->ensureDefaults();
        return view('pages/settings/template_designer', array_merge($this->data, [
            'title'=>'Template Designer', 'outputs'=>$this->templates->outputs(),
            'templates'=>$this->templates->templates(),
        ]));
    }

    public function save()
    {
        try {
            $id=$this->templates->save($this->request->getPost(),(int)$this->request->getPost('id'));
            return redirect()->to(base_url('template-designer'))->with('template_success','Template saved.');
        } catch (Throwable $error) {
            return redirect()->to(base_url('template-designer'))->with('template_error',$error->getMessage())->withInput();
        }
    }

    public function delete(int $id)
    {
        try {
            $this->templates->delete($id);
            return redirect()->to(base_url('template-designer'))->with('template_success','Template deleted and module default restored.');
        } catch (Throwable $error) {
            return redirect()->to(base_url('template-designer'))->with('template_error',$error->getMessage());
        }
    }
}
