<h2>Understand the topic</h2>
<p>A form collects values using named controls and sends them to a destination. Labels describe fields, name identifies a submitted value, and a submit button initiates submission. Browser validation helps people correct common mistakes, but the receiving server must validate again. This demonstration intercepts submission and shows the name locally; it does not save anything or send an email.</p>
<h2>Worked example</h2>
<pre><code>&lt;form id=&quot;join&quot;&gt;
  &lt;label for=&quot;full-name&quot;&gt;Full name&lt;/label&gt;
  &lt;input id=&quot;full-name&quot; name=&quot;full_name&quot; autocomplete=&quot;name&quot; required&gt;
  &lt;button type=&quot;submit&quot;&gt;Preview registration&lt;/button&gt;
&lt;/form&gt;
&lt;p id=&quot;result&quot; role=&quot;status&quot;&gt;&lt;/p&gt;
&lt;script&gt;
document.querySelector(&quot;#join&quot;).addEventListener(&quot;submit&quot;, (event) =&gt; {
  event.preventDefault();
  const data = new FormData(event.currentTarget);
  document.querySelector(&quot;#result&quot;).textContent = &quot;Welcome, &quot; + data.get(&quot;full_name&quot;) + &quot;. This is a preview.&quot;;
});
&lt;/script&gt;</code></pre>
<p>The browser checks required before firing a successful submit event. FormData reads the name field because its control has a name. preventDefault keeps this demo on the page.</p>
<h2>Practice</h2>
<p>Add a required email field with an associated label and an email autocomplete value.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;label for=&quot;member-email&quot;&gt;Email&lt;/label&gt;
&lt;input id=&quot;member-email&quot; name=&quot;email&quot; type=&quot;email&quot; autocomplete=&quot;email&quot; required&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>A placeholder is not a label, and a field without name is normally omitted from the submitted form data.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
