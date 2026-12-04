<h2>Understand the topic</h2>
<p>Controls can be associated with a form using its id through the form attribute, even when they are outside that form in the DOM. Submit buttons can override action, method, and encoding using formaction, formmethod, and formenctype. formnovalidate skips browser validation for that submission, which can be useful for saving a draft but does not remove server checks.</p>
<h2>Worked example</h2>
<pre><code>&lt;form id=&quot;application&quot; action=&quot;/applications&quot; method=&quot;post&quot;&gt;
  &lt;label for=&quot;applicant&quot;&gt;Name&lt;/label&gt;&lt;input id=&quot;applicant&quot; name=&quot;name&quot; required&gt;
  &lt;button type=&quot;submit&quot;&gt;Submit application&lt;/button&gt;
  &lt;button type=&quot;submit&quot; formaction=&quot;/drafts&quot; formnovalidate&gt;Save draft&lt;/button&gt;
&lt;/form&gt;
&lt;label for=&quot;reference&quot;&gt;Reference&lt;/label&gt;&lt;input id=&quot;reference&quot; name=&quot;reference&quot; form=&quot;application&quot;&gt;</code></pre>
<p>The external reference field belongs to application because form matches its id. The draft button selects a different endpoint and bypasses browser validation only.</p>
<h2>Practice</h2>
<p>Write a submit button outside a form whose id is registration.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;button type=&quot;submit&quot; form=&quot;registration&quot;&gt;Send registration&lt;/button&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>The form attribute refers to an id, not an action URL. All example endpoints require server implementation.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
